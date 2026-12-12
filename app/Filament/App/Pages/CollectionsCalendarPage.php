<?php

namespace App\Filament\App\Pages;

use App\Models\Branch;
use App\Models\CollectionActivity;
use App\Models\LoanScheduleItem;
use App\Models\OutboundMessage;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Every instalment due this month, day by day, turned into a field list: who to call or visit,
 * what they owe, and what was last done about it.
 */
class CollectionsCalendarPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Collections';
    protected static ?string $navigationLabel = 'Collections calendar';
    protected static ?string $title = 'Collections calendar';
    protected static ?string $slug = 'collections-calendar';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.app.pages.collections-calendar';

    #[Url] public string $month = '';
    #[Url] public string $day = '';
    #[Url] public string $officer = '';
    #[Url] public string $branch = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('loans:read');
    }

    public function mount(): void
    {
        $this->month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->day)) {
            $this->day = now()->format('Y-m') === $this->month ? now()->toDateString() : $this->month . '-01';
        }
        if ($this->officer === '' && auth()->user()->hasRole('credit_officer')) {
            $this->officer = 'me';
        }
    }

    public function shiftMonth(int $by): void
    {
        $m = Carbon::createFromFormat('Y-m-d', $this->month . '-01')->addMonthsNoOverflow($by);
        $this->month = $m->format('Y-m');
        $this->day = $m->isSameMonth(now()) ? now()->toDateString() : $m->toDateString();
    }

    public function goToday(): void
    {
        $this->month = now()->format('Y-m');
        $this->day = now()->toDateString();
    }

    public function pickDay(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->day = $date;
        }
    }

    private function filters(): array
    {
        return PortfolioService::scopeFilters(array_filter([
            'officer_id' => $this->officer === 'me' ? auth()->id() : $this->officer,
            'branch_id' => $this->branch,
        ]));
    }

    protected function getViewData(): array
    {
        $first = Carbon::createFromFormat('Y-m-d', $this->month . '-01')->startOfDay();
        $last = $first->copy()->endOfMonth();
        $gridStart = $first->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $last->copy()->endOfWeek(Carbon::SUNDAY);
        $today = now()->startOfDay();
        $filters = $this->filters();

        $items = PortfolioService::dueBetween($gridStart, $gridEnd, $filters);
        $byDay = $items->groupBy(fn ($i) => $i->due_date->toDateString());

        $promises = CollectionActivity::query()
            ->where('type', 'promise_to_pay')
            ->whereBetween('promised_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->whereHas('loan', fn ($q) => PortfolioService::applyLoanFilters($q, $filters))
            ->with('loan.customer')
            ->get()
            ->groupBy(fn ($a) => $a->promised_date->toDateString());

        $days = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $key = $d->toDateString();
            $list = $byDay[$key] ?? collect();
            $due = $list->sum('ch_due');
            $paid = $list->sum('ch_paid');
            $open = $list->where('ch_left', '>', 0.004)->count();
            $days[] = [
                'date' => $key,
                'num' => $d->day,
                'inMonth' => $d->month === $first->month,
                'isToday' => $d->isSameDay($today),
                'isPast' => $d->lt($today),
                'count' => $list->count(),
                'open' => $open,
                'due' => $due,
                'left' => $list->sum('ch_left'),
                'pct' => $due > 0 ? (int) round(min(100, $paid / $due * 100)) : 0,
                'promises' => ($promises[$key] ?? collect())->count(),
                'tone' => match (true) {
                    $list->isEmpty() => 'none',
                    $open === 0 => 'done',
                    $d->lt($today) => 'missed',
                    $d->isSameDay($today) => 'today',
                    default => 'upcoming',
                },
            ];
        }

        $monthItems = $items->filter(fn ($i) => $i->due_date->between($first, $last));
        $expected = $monthItems->sum('ch_due');
        $collected = $monthItems->sum('ch_paid');
        $missed = $monthItems->filter(fn ($i) => $i->due_date->lt($today))->sum('ch_left');

        $selected = ($byDay[$this->day] ?? collect())->sortByDesc('ch_left')->values();
        $lastTouch = CollectionActivity::query()
            ->whereIn('loan_id', $selected->pluck('loan_id')->unique())
            ->with('creator')
            ->orderByDesc('created_at')
            ->get()
            ->unique('loan_id')
            ->keyBy('loan_id');

        $scope = PortfolioService::visibleBranchIds();

        return [
            'monthLabel' => $first->format('F Y'),
            'weekdays' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'days' => $days,
            'tiles' => [
                'expected' => $expected,
                'collected' => $collected,
                'missed' => $missed,
                'rate' => $expected > 0 ? $collected / $expected * 100 : 0,
                'instalments' => $monthItems->count(),
                'promises' => $promises->flatten()->filter(fn ($p) => $p->promised_date->between($first, $last))->count(),
            ],
            'selectedLabel' => Carbon::parse($this->day)->format('l j F'),
            'selected' => $selected,
            'selectedPromises' => $promises[$this->day] ?? collect(),
            'lastTouch' => $lastTouch,
            'today' => $today,
            'officers' => User::query()->whereIn('id', \App\Models\Loan::query()->select('officer_id'))->orderBy('full_name')->pluck('full_name', 'id'),
            'branches' => Branch::query()->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))->orderBy('name')->pluck('name', 'id'),
        ];
    }

    public function logActivityAction(): Action
    {
        return Action::make('logActivity')
            ->label('Log')
            ->icon('heroicon-m-pencil-square')
            ->size('sm')
            ->color('gray')
            ->modalHeading(fn (array $arguments) => 'Log follow-up · ' . ($arguments['name'] ?? ''))
            ->modalSubmitActionLabel('Save')
            ->modalWidth('lg')
            ->visible(fn () => auth()->user()->can('collections:write'))
            ->form([
                Select::make('type')->label('What happened')->required()->live()->native(false)
                    ->options(['call' => 'Phone call', 'visit' => 'Field visit', 'sms' => 'SMS sent', 'promise_to_pay' => 'Promise to pay', 'note' => 'Note'])
                    ->default('call'),
                Textarea::make('note')->label('Notes')->required()->rows(3)->placeholder('Who you spoke to and what was agreed'),
                TextInput::make('promised_amount')->label('Amount promised')->prefix('K')->numeric()->minValue(0.01)
                    ->visible(fn (Get $get) => $get('type') === 'promise_to_pay')->required(fn (Get $get) => $get('type') === 'promise_to_pay'),
                DatePicker::make('promised_date')->label('Promised for')->native(false)->minDate(today())
                    ->visible(fn (Get $get) => $get('type') === 'promise_to_pay')->required(fn (Get $get) => $get('type') === 'promise_to_pay'),
            ])
            ->action(function (array $data, array $arguments) {
                $item = LoanScheduleItem::with('loan')->findOrFail($arguments['item']);
                $isPromise = $data['type'] === 'promise_to_pay';
                $activity = CollectionActivity::create([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $item->tenant_id,
                    'loan_id' => $item->loan_id,
                    'type' => $data['type'],
                    'note' => $data['note'],
                    'promised_amount' => $isPromise ? $data['promised_amount'] : null,
                    'promised_date' => $isPromise ? $data['promised_date'] : null,
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);
                AuditService::log('collection.logged', 'collection_activity', $activity->id, ['type' => $data['type']]);
                Notification::make()->title('Follow-up saved')->success()->send();
            });
    }

    public function remindAction(): Action
    {
        return Action::make('remind')
            ->label('SMS')
            ->icon('heroicon-m-chat-bubble-left-ellipsis')
            ->size('sm')
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-chat-bubble-left-ellipsis')
            ->modalHeading('Send a payment reminder?')
            ->modalDescription(fn (array $arguments) => 'An SMS reminder goes to ' . ($arguments['name'] ?? 'the borrower') . '. Only one reminder per instalment per day.')
            ->modalSubmitActionLabel('Queue SMS')
            ->visible(fn () => auth()->user()->can('collections:write'))
            ->action(function (array $arguments) {
                $item = LoanScheduleItem::with('loan.customer')->findOrFail($arguments['item']);
                $customer = $item->loan->customer;
                $left = (float) $item->total_due - (float) $item->total_paid;
                if (! $customer?->phone || $left <= 0) {
                    Notification::make()->title('Nothing to remind')->body('No phone number, or the instalment is paid.')->warning()->send();

                    return;
                }
                $when = $item->due_date->isPast() && ! $item->due_date->isToday()
                    ? 'was due on ' . $item->due_date->format('d M Y')
                    : 'is due on ' . $item->due_date->format('d M Y');
                $queued = OutboundMessage::queue(
                    $item->tenant_id,
                    $customer->phone,
                    'manual_reminder',
                    "Dear {$customer->first_name}, your loan {$item->loan->loan_number} payment of " . OutboundMessage::kwacha($left) . " $when. Thank you for paying on time.",
                    $item,
                    'manual_reminder:' . $item->id . ':' . now()->toDateString(),
                );
                if ($queued) {
                    CollectionActivity::create([
                        'id' => (string) Str::uuid(),
                        'tenant_id' => $item->tenant_id,
                        'loan_id' => $item->loan_id,
                        'type' => 'sms',
                        'note' => 'Payment reminder SMS queued for ' . OutboundMessage::kwacha($left),
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                    ]);
                }
                Notification::make()
                    ->title($queued ? 'Reminder queued' : 'Already reminded today')
                    ->{$queued ? 'success' : 'warning'}()
                    ->send();
            });
    }
}
