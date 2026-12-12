<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanScheduleItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Portfolio figures shared by the collections calendar, the pipeline and the reports, so every
 * screen agrees on what "in arrears" and "PAR" mean.
 *
 * An instalment counts as unpaid while anything on it (principal, interest, fees, penalties) is
 * still owed, not only principal, so interest-only instalments are not missed.
 */
class PortfolioService
{
    /** Aging bands, oldest last. Keys are the labels shown on screen. */
    public const BUCKETS = [
        'Current' => [0, 0],
        '1–30 days' => [1, 30],
        '31–60 days' => [31, 60],
        '61–90 days' => [61, 90],
        '90+ days' => [91, PHP_INT_MAX],
    ];

    public const DUE_SQL = '(principal_due + interest_due + fee_due + penalty_due)';
    public const PAID_SQL = '(principal_paid + interest_paid + fee_paid + penalty_paid)';

    public static function bucketFor(int $daysPastDue): string
    {
        foreach (self::BUCKETS as $label => [$from, $to]) {
            if ($daysPastDue >= $from && $daysPastDue <= $to) {
                return $label;
            }
        }

        return 'Current';
    }

    /**
     * Filters accepted everywhere: branch_id, product_id, officer_id (all optional), and
     * branch_ids, the branches a branch-scoped user may see.
     */
    public static function applyLoanFilters($q, array $filters, string $prefix = '')
    {
        foreach (['branch_id', 'product_id', 'officer_id'] as $key) {
            if (! empty($filters[$key])) {
                $q->where($prefix . $key, $filters[$key]);
            }
        }
        if (isset($filters['branch_ids'])) {
            $q->whereIn($prefix . 'branch_id', $filters['branch_ids']);
        }

        return $q;
    }

    /** The branches the signed-in user may see, or null for every branch. */
    public static function visibleBranchIds(): ?array
    {
        $user = auth()->user();

        return $user && $user->isBranchScoped() ? $user->branches()->pluck('branches.id')->all() : null;
    }

    /** Base filters for the signed-in user: their branch scope, if any. */
    public static function scopeFilters(array $filters = []): array
    {
        $branches = self::visibleBranchIds();

        return $branches === null ? $filters : $filters + ['branch_ids' => $branches];
    }

    /**
     * One row per active loan with what it still owes, how much of that is late, and how late.
     *
     * @return Collection<int, object{loan: Loan, outstanding: float, arrears: float, dpd: int, bucket: string, next_due: ?Carbon}>
     */
    public static function positions(array $filters = [], ?Carbon $asOf = null): Collection
    {
        $asOf = ($asOf ?? now())->copy()->startOfDay();
        $day = $asOf->toDateString();

        $loans = self::applyLoanFilters(Loan::active(), $filters)
            ->with(['customer', 'branch', 'product', 'officer'])
            ->get()
            ->keyBy('id');

        if ($loans->isEmpty()) {
            return collect();
        }

        $due = self::DUE_SQL;
        $paid = self::PAID_SQL;
        $figures = LoanScheduleItem::query()
            ->whereIn('loan_id', $loans->keys())
            ->groupBy('loan_id')
            ->selectRaw('loan_id')
            ->selectRaw('SUM(principal_due - principal_paid) AS outstanding')
            ->selectRaw("SUM(CASE WHEN due_date < ? THEN $due - $paid ELSE 0 END) AS arrears", [$day])
            ->selectRaw("MIN(CASE WHEN due_date < ? AND $due > $paid THEN due_date END) AS oldest_late", [$day])
            ->selectRaw("MIN(CASE WHEN due_date >= ? AND $due > $paid THEN due_date END) AS next_due", [$day])
            ->get()
            ->keyBy('loan_id');

        return $loans->map(function (Loan $loan) use ($figures, $asOf) {
            $f = $figures[$loan->id] ?? null;
            $dpd = $f && $f->oldest_late ? (int) Carbon::parse($f->oldest_late)->diffInDays($asOf) : 0;

            return (object) [
                'loan' => $loan,
                'outstanding' => max(0, (float) ($f->outstanding ?? 0)),
                'arrears' => max(0, (float) ($f->arrears ?? 0)),
                'dpd' => $dpd,
                'bucket' => self::bucketFor($dpd),
                'next_due' => $f && $f->next_due ? Carbon::parse($f->next_due) : null,
            ];
        })->values();
    }

    /**
     * Aging table: per band, how many loans, their outstanding principal, the late amount and the
     * band's share of the book.
     */
    public static function aging(Collection $positions): array
    {
        $total = $positions->sum('outstanding');
        $rows = [];
        foreach (array_keys(self::BUCKETS) as $label) {
            $in = $positions->where('bucket', $label);
            $outstanding = $in->sum('outstanding');
            $rows[] = [
                'label' => $label,
                'loans' => $in->count(),
                'outstanding' => $outstanding,
                'arrears' => $in->sum('arrears'),
                'share' => $total > 0 ? $outstanding / $total * 100 : 0,
            ];
        }

        return $rows;
    }

    /** Portfolio at risk: share of outstanding principal on loans more than $days late. */
    public static function par(Collection $positions, int $days): float
    {
        $total = $positions->sum('outstanding');

        return $total > 0 ? $positions->where('dpd', '>', $days)->sum('outstanding') / $total * 100 : 0.0;
    }

    /**
     * Group positions by a key (branch, product, officer) for the breakdown tables.
     *
     * @param  callable(object): array{0: string, 1: string}  $key  returns [id, label]
     */
    public static function breakdown(Collection $positions, callable $key): array
    {
        return $positions
            ->groupBy(fn ($p) => $key($p)[0])
            ->map(function (Collection $group) use ($key) {
                $outstanding = $group->sum('outstanding');
                $atRisk = $group->where('dpd', '>', 30)->sum('outstanding');

                return [
                    'label' => $key($group->first())[1],
                    'loans' => $group->count(),
                    'outstanding' => $outstanding,
                    'arrears' => $group->sum('arrears'),
                    'par30' => $outstanding > 0 ? $atRisk / $outstanding * 100 : 0,
                ];
            })
            ->sortByDesc('outstanding')
            ->values()
            ->all();
    }

    /**
     * Instalments falling due in a date range on live loans, with what is left to pay on each.
     */
    public static function dueBetween(Carbon $from, Carbon $to, array $filters = []): Collection
    {
        return LoanScheduleItem::query()
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('loan', fn ($q) => self::applyLoanFilters($q->whereIn('status', ['active', 'closed']), $filters))
            ->with(['loan.customer', 'loan.officer', 'loan.branch'])
            ->orderBy('due_date')
            ->get()
            ->map(function (LoanScheduleItem $item) {
                $item->ch_due = (float) $item->total_due;
                $item->ch_paid = (float) $item->total_paid;
                $item->ch_left = max(0, $item->ch_due - $item->ch_paid);

                return $item;
            });
    }

    /**
     * Money received in a period, split into what it paid off: interest, fees and penalties are
     * income; principal is the loan coming back.
     */
    public static function receiptsBreakdown(Carbon $from, Carbon $to, array $filters = []): array
    {
        $rows = DB::table('payment_allocations as a')
            ->join('payments as p', 'p.id', '=', 'a.payment_id')
            ->join('loans as l', 'l.id', '=', 'p.loan_id')
            ->where('p.status', 'posted')
            ->whereBetween('p.received_on', [$from->toDateString(), $to->toDateString()])
            ->when(app()->bound('tenant'), fn ($q) => $q->where('p.tenant_id', app('tenant')->id))
            ->tap(fn ($q) => self::applyLoanFilters($q, $filters, 'l.'))
            ->groupBy('a.component')
            ->selectRaw('a.component, SUM(a.amount) AS amount')
            ->pluck('amount', 'component');

        return [
            'principal' => (float) ($rows['principal'] ?? 0),
            'interest' => (float) ($rows['interest'] ?? 0),
            'fee' => (float) ($rows['fee'] ?? 0),
            'penalty' => (float) ($rows['penalty'] ?? 0),
        ];
    }
}
