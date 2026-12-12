<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\LoanApplicationResource;
use App\Filament\App\Resources\LoanResource;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Services\PortfolioService;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * Kanban-style board of every deal in flight, from credit review to cash out, with how long each
 * has sat in its stage. Cards past the stage's target time are flagged.
 */
class PipelinePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-view-columns';
    protected static ?string $navigationGroup = 'Portfolio';
    protected static ?string $navigationLabel = 'Pipeline board';
    protected static ?string $title = 'Pipeline board';
    protected static ?string $slug = 'pipeline';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.app.pages.pipeline';

    /** Target days in each stage before a card is flagged. */
    public const SLA = ['review' => 2, 'approved' => 2, 'disburse' => 1];

    private const PER_COLUMN = 60;

    #[Url] public string $branch = '';
    #[Url] public bool $mine = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('applications:read');
    }

    protected function getViewData(): array
    {
        $scope = PortfolioService::visibleBranchIds();
        $me = auth()->id();
        $now = now();
        $scoped = function ($q, string $ownerColumn) use ($scope, $me) {
            return $q
                ->when($scope !== null, fn ($q) => $q->whereIn('branch_id', $scope))
                ->when($this->branch !== '', fn ($q) => $q->where('branch_id', $this->branch))
                ->when($this->mine, fn ($q) => $q->where($ownerColumn, $me));
        };

        $review = $scoped(LoanApplication::query()->where('status', 'submitted'), 'submitted_by')
            ->with(['customer', 'product', 'branch'])->orderBy('submitted_at')->limit(self::PER_COLUMN)->get()
            ->map(fn (LoanApplication $a) => $this->card(
                $a->customer->full_name, $a->application_number, (float) $a->amount, $a->product?->name, $a->branch?->name,
                $a->submitted_at, 'review', LoanApplicationResource::getUrl('view', ['record' => $a]),
                array_filter([$a->channel === 'self_service' ? 'Online' : null, $a->borrower_signed_at ? 'Signed' : null]),
            ));

        $approved = $scoped(LoanApplication::query()->where('status', 'approved')->doesntHave('loan'), 'submitted_by')
            ->with(['customer', 'product', 'branch'])->orderBy('decided_at')->limit(self::PER_COLUMN)->get()
            ->map(fn (LoanApplication $a) => $this->card(
                $a->customer->full_name, $a->application_number, (float) $a->amount, $a->product?->name, $a->branch?->name,
                $a->decided_at ?? $a->submitted_at, 'approved', LoanApplicationResource::getUrl('view', ['record' => $a]),
                ['Ready to book'],
            ));

        $disburse = $scoped(Loan::query()->where('status', 'pending_disbursement'), 'officer_id')
            ->with(['customer', 'product', 'branch', 'disbursements'])->orderBy('created_at')->limit(self::PER_COLUMN)->get()
            ->map(function (Loan $l) {
                $latest = $l->disbursements->sortByDesc('requested_at')->first();
                $tag = match ($latest?->status) {
                    'requested' => 'Awaiting authorisation',
                    'rejected' => 'Request rejected',
                    default => 'Not requested',
                };

                return $this->card(
                    $l->customer->full_name, $l->loan_number, (float) $l->principal, $l->product?->name, $l->branch?->name,
                    $l->created_at, 'disburse', LoanResource::getUrl('view', ['record' => $l]), [$tag],
                );
            });

        $live = $scoped(Loan::query()->whereIn('status', ['active', 'closed'])->where('disbursed_on', '>=', $now->copy()->subDays(30)->toDateString()), 'officer_id')
            ->with(['customer', 'product', 'branch'])->orderByDesc('disbursed_on')->limit(self::PER_COLUMN)->get()
            ->map(fn (Loan $l) => $this->card(
                $l->customer->full_name, $l->loan_number, (float) $l->principal, $l->product?->name, $l->branch?->name,
                $l->disbursed_on, 'live', LoanResource::getUrl('view', ['record' => $l]), [],
            ));

        $columns = [
            ['key' => 'review', 'title' => 'Credit review', 'hint' => 'Submitted, waiting for a decision', 'icon' => 'heroicon-m-magnifying-glass', 'cards' => $review],
            ['key' => 'approved', 'title' => 'Approved', 'hint' => 'Book the loan and request cash out', 'icon' => 'heroicon-m-check-badge', 'cards' => $approved],
            ['key' => 'disburse', 'title' => 'Disbursement', 'hint' => 'A second person authorises the payout', 'icon' => 'heroicon-m-banknotes', 'cards' => $disburse],
            ['key' => 'live', 'title' => 'Disbursed', 'hint' => 'Paid out in the last 30 days', 'icon' => 'heroicon-m-rocket-launch', 'cards' => $live],
        ];

        // Headline figures over the last 90 days.
        $since = $now->copy()->subDays(90);
        $decided = $scoped(LoanApplication::query()->whereIn('status', ['approved', 'rejected'])->where('decided_at', '>=', $since), 'submitted_by')
            ->selectRaw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS yes, COUNT(*) AS total")->first();
        $turnaround = $scoped(Loan::query()->whereNotNull('disbursed_on')->where('disbursed_on', '>=', $since->toDateString()), 'officer_id')
            ->with('application:id,submitted_at')->get()
            ->map(fn (Loan $l) => $l->application?->submitted_at ? max(0, $l->application->submitted_at->startOfDay()->diffInDays($l->disbursed_on)) : null)
            ->filter(fn ($d) => $d !== null);

        $inFlight = collect($columns)->take(3)->flatMap(fn ($c) => $c['cards']);

        return [
            'columns' => $columns,
            'stats' => [
                'value' => $inFlight->sum('amount'),
                'count' => $inFlight->count(),
                'late' => $inFlight->where('late', true)->count(),
                'approval' => $decided && $decided->total ? $decided->yes / $decided->total * 100 : null,
                'turnaround' => $turnaround->isNotEmpty() ? $turnaround->median() : null,
            ],
            'branches' => Branch::query()->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))->orderBy('name')->pluck('name', 'id'),
        ];
    }

    private function card(string $name, string $ref, float $amount, ?string $product, ?string $branch, $since, string $stage, string $url, array $tags): array
    {
        $since = $since ? Carbon::parse($since) : now();
        $days = (int) $since->copy()->startOfDay()->diffInDays(now()->startOfDay());
        $sla = self::SLA[$stage] ?? null;

        return [
            'name' => $name,
            'initials' => collect(explode(' ', $name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode(''),
            'ref' => $ref,
            'amount' => $amount,
            'product' => $product,
            'branch' => $branch,
            'days' => $days,
            'late' => $sla !== null && $days > $sla,
            'url' => $url,
            'tags' => $tags,
        ];
    }
}
