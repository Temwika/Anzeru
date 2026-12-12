@php
    $k = fn ($v) => 'K ' . number_format((float) $v, 0);
@endphp

<x-filament-panels::page>
    <div class="cx">
        <div class="cx-toolbar">
            <div class="cx-kpis cx-kpis-inline">
                <div class="cx-kpi">
                    <span>In the pipeline</span>
                    <strong>{{ $k($stats['value']) }}</strong>
                    <small>{{ $stats['count'] }} {{ \Illuminate\Support\Str::plural('deal', $stats['count']) }} before cash out</small>
                </div>
                <div @class(['cx-kpi', 'cx-kpi-bad' => $stats['late'] > 0])>
                    <span>Waiting too long</span>
                    <strong>{{ $stats['late'] }}</strong>
                    <small>Past the stage's target time</small>
                </div>
                <div class="cx-kpi">
                    <span>Approval rate</span>
                    <strong>{{ $stats['approval'] === null ? '—' : number_format($stats['approval'], 0) . '%' }}</strong>
                    <small>Decisions in the last 90 days</small>
                </div>
                <div class="cx-kpi cx-kpi-good">
                    <span>Apply to cash</span>
                    <strong>{{ $stats['turnaround'] === null ? '—' : number_format($stats['turnaround'], 0) . ' days' }}</strong>
                    <small>Median, last 90 days</small>
                </div>
            </div>
        </div>

        <div class="cx-toolbar">
            <div class="cx-segment" role="group" aria-label="Whose work">
                <button type="button" wire:click="$set('mine', false)" @class(['is-on' => ! $mine])>Everyone</button>
                <button type="button" wire:click="$set('mine', true)" @class(['is-on' => $mine])>My work</button>
            </div>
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

        <div class="cx-board">
            @foreach ($columns as $col)
                <section class="cx-lane cx-lane-{{ $col['key'] }}" aria-label="{{ $col['title'] }}">
                    <header class="cx-lane-head">
                        <span class="cx-lane-icon"><x-filament::icon :icon="$col['icon']" class="cx-i" /></span>
                        <div>
                            <h3>{{ $col['title'] }} <em>{{ $col['cards']->count() }}</em></h3>
                            <p>{{ $col['hint'] }}</p>
                        </div>
                    </header>
                    <p class="cx-lane-sum">{{ $k($col['cards']->sum('amount')) }}</p>
                    <div class="cx-lane-body">
                        @forelse ($col['cards'] as $card)
                            <a href="{{ $card['url'] }}" @class(['cx-deal', 'is-late' => $card['late']]) wire:key="{{ $col['key'] }}-{{ $card['ref'] }}">
                                <div class="cx-deal-top">
                                    <span class="cx-avatar cx-avatar-sm" aria-hidden="true">{{ $card['initials'] }}</span>
                                    <div class="cx-deal-who">
                                        <strong>{{ $card['name'] }}</strong>
                                        <span>{{ $card['ref'] }}</span>
                                    </div>
                                </div>
                                <p class="cx-deal-amt">{{ $k($card['amount']) }}</p>
                                <p class="cx-deal-meta">{{ collect([$card['product'], $card['branch']])->filter()->implode(' · ') }}</p>
                                <div class="cx-deal-foot">
                                    @foreach ($card['tags'] as $tag)
                                        <span class="cx-tag">{{ $tag }}</span>
                                    @endforeach
                                    <span @class(['cx-age', 'is-late' => $card['late']]) title="Days in this stage">
                                        <x-filament::icon icon="heroicon-m-clock" class="cx-i-xs" />
                                        {{ $card['days'] === 0 ? 'Today' : $card['days'] . 'd' }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="cx-lane-empty">Clear</div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
