@php
    $k = fn ($v) => 'K ' . number_format((float) $v, 0);
    $k2 = fn ($v) => 'K ' . number_format((float) $v, 2);
    $typeLabel = ['call' => 'Call', 'visit' => 'Visit', 'sms' => 'SMS', 'promise_to_pay' => 'Promise', 'note' => 'Note'];
@endphp

<x-filament-panels::page>
    <div class="cx">
        {{-- Toolbar: month navigation and filters --}}
        <div class="cx-toolbar">
            <div class="cx-monthnav">
                <button type="button" class="cx-icon-btn" wire:click="shiftMonth(-1)" aria-label="Previous month">
                    <x-filament::icon icon="heroicon-m-chevron-left" class="cx-i" />
                </button>
                <h2 class="cx-month">{{ $monthLabel }}</h2>
                <button type="button" class="cx-icon-btn" wire:click="shiftMonth(1)" aria-label="Next month">
                    <x-filament::icon icon="heroicon-m-chevron-right" class="cx-i" />
                </button>
                <button type="button" class="cx-chip" wire:click="goToday">Today</button>
            </div>
            <div class="cx-filters">
                <label class="cx-select">
                    <span>Officer</span>
                    <select wire:model.live="officer">
                        <option value="">Everyone</option>
                        <option value="me">My loans</option>
                        @foreach ($officers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="cx-select">
                    <span>Branch</span>
                    <select wire:model.live="branch">
                        <option value="">All branches</option>
                        @foreach ($branches as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        {{-- Month at a glance --}}
        <div class="cx-kpis">
            <div class="cx-kpi">
                <span>Expected this month</span>
                <strong>{{ $k($tiles['expected']) }}</strong>
                <small>{{ $tiles['instalments'] }} instalments</small>
            </div>
            <div class="cx-kpi cx-kpi-good">
                <span>Collected</span>
                <strong>{{ $k($tiles['collected']) }}</strong>
                <div class="cx-meter" role="img" aria-label="{{ round($tiles['rate']) }}% collected"><i style="width: {{ min(100, $tiles['rate']) }}%"></i></div>
                <small>{{ number_format($tiles['rate'], 1) }}% of expected</small>
            </div>
            <div @class(['cx-kpi', 'cx-kpi-bad' => $tiles['missed'] > 0])>
                <span>Missed so far</span>
                <strong>{{ $k($tiles['missed']) }}</strong>
                <small>Past due dates still unpaid</small>
            </div>
            <div class="cx-kpi">
                <span>Promises to pay</span>
                <strong>{{ $tiles['promises'] }}</strong>
                <small>Falling in {{ \Illuminate\Support\Str::before($monthLabel, ' ') }}</small>
            </div>
        </div>

        <div class="cx-split">
            {{-- Calendar grid --}}
            <section class="cx-card cx-cal" aria-label="Instalments by day">
                <div class="cx-cal-head">
                    @foreach ($weekdays as $w)
                        <span>{{ $w }}</span>
                    @endforeach
                </div>
                <div class="cx-cal-grid">
                    @foreach ($days as $d)
                        <button type="button" wire:click="pickDay('{{ $d['date'] }}')" wire:key="day-{{ $d['date'] }}"
                            @class([
                                'cx-day', 'cx-day-' . $d['tone'],
                                'is-out' => ! $d['inMonth'],
                                'is-today' => $d['isToday'],
                                'is-selected' => $d['date'] === $day,
                            ])
                            aria-pressed="{{ $d['date'] === $day ? 'true' : 'false' }}"
                            aria-label="{{ \Illuminate\Support\Carbon::parse($d['date'])->format('j F') }}: {{ $d['count'] }} instalments, {{ $d['open'] }} unpaid">
                            <span class="cx-day-num">{{ $d['num'] }}</span>
                            @if ($d['count'])
                                <span class="cx-day-amt">{{ $k($d['left'] > 0 ? $d['left'] : $d['due']) }}</span>
                                <span class="cx-day-meta">
                                    @if ($d['open'])
                                        {{ $d['open'] }} open
                                    @else
                                        <x-filament::icon icon="heroicon-m-check" class="cx-i-xs" /> paid
                                    @endif
                                </span>
                                <span class="cx-day-bar"><i style="width: {{ $d['pct'] }}%"></i></span>
                            @endif
                            @if ($d['promises'])
                                <span class="cx-day-dot" title="{{ $d['promises'] }} promise(s) to pay">{{ $d['promises'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <div class="cx-legend">
                    <span><i class="cx-sw cx-sw-done"></i>Paid</span>
                    <span><i class="cx-sw cx-sw-today"></i>Due today</span>
                    <span><i class="cx-sw cx-sw-upcoming"></i>Upcoming</span>
                    <span><i class="cx-sw cx-sw-missed"></i>Missed</span>
                    <span><i class="cx-sw cx-sw-promise"></i>Promise to pay</span>
                </div>
            </section>

            {{-- The selected day's field list --}}
            <section class="cx-card cx-agenda" aria-live="polite">
                <header class="cx-agenda-head">
                    <div>
                        <p class="cx-eyebrow">Field list</p>
                        <h3>{{ $selectedLabel }}</h3>
                    </div>
                    <span class="cx-count">{{ $selected->count() }}</span>
                </header>

                @if ($selectedPromises->count())
                    <div class="cx-promises">
                        @foreach ($selectedPromises as $p)
                            <div class="cx-promise">
                                <x-filament::icon icon="heroicon-m-hand-raised" class="cx-i-sm" />
                                <span><strong>{{ $p->loan->customer->full_name }}</strong> promised {{ $k2($p->promised_amount) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @forelse ($selected as $item)
                    @php
                        $loan = $item->loan;
                        $c = $loan->customer;
                        $late = $item->ch_left > 0.004 && $item->due_date->lt($today);
                        $done = $item->ch_left <= 0.004;
                        $touch = $lastTouch[$item->loan_id] ?? null;
                        $initials = strtoupper(mb_substr($c->first_name, 0, 1) . mb_substr($c->last_name, 0, 1));
                    @endphp
                    <article @class(['cx-row', 'is-late' => $late, 'is-done' => $done]) wire:key="row-{{ $item->id }}">
                        <span class="cx-avatar" aria-hidden="true">{{ $initials }}</span>
                        <div class="cx-row-main">
                            <a class="cx-row-name" href="{{ \App\Filament\App\Resources\LoanResource::getUrl('view', ['record' => $loan]) }}">{{ $c->full_name }}</a>
                            <p class="cx-row-sub">
                                {{ $loan->loan_number }} · #{{ $item->installment_no }}
                                @if ($c->phone) · <a href="tel:{{ $c->phone }}" class="cx-link">{{ $c->phone }}</a>@endif
                                @if ($loan->officer) · {{ $loan->officer->full_name }}@endif
                            </p>
                            @if ($touch)
                                <p class="cx-row-touch">
                                    <x-filament::icon icon="heroicon-m-clock" class="cx-i-xs" />
                                    {{ $typeLabel[$touch->type] ?? $touch->type }} {{ $touch->created_at->diffForHumans() }}: {{ \Illuminate\Support\Str::limit($touch->note, 60) }}
                                </p>
                            @endif
                        </div>
                        <div class="cx-row-side">
                            @if ($done)
                                <span class="cx-tag cx-tag-good">Paid</span>
                            @else
                                <strong class="cx-row-amt">{{ $k2($item->ch_left) }}</strong>
                                <span @class(['cx-tag', 'cx-tag-bad' => $late, 'cx-tag-warn' => ! $late])>
                                    {{ $late ? $item->due_date->diffInDays($today) . ' days late' : ($item->due_date->isSameDay($today) ? 'Due today' : 'Upcoming') }}
                                </span>
                                <div class="cx-row-actions">
                                    {{ ($this->remindAction)(['item' => $item->id, 'name' => $c->full_name]) }}
                                    {{ ($this->logActivityAction)(['item' => $item->id, 'name' => $c->full_name]) }}
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="cx-empty">
                        <x-filament::icon icon="heroicon-o-sun" class="cx-empty-i" />
                        <p>Nothing falls due on this day.</p>
                        <small>Pick a day with an amount on the calendar.</small>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</x-filament-panels::page>
