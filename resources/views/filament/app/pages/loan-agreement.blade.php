@php
    $k = fn ($v) => $svc::kwacha((float) $v);
    $customer = $loan->customer;
    $steps = [1 => 'Particulars', 2 => 'Terms', 3 => 'Signatures'];
    $done = $agreement->isComplete();
    $guarantor = $guarantorList->firstWhere('id', $agreement->guarantor_id);
    $borrowerItems = $items->where('pledged_by', '!=', 'guarantor');
    $guarantorItems = $items->where('pledged_by', 'guarantor');
    $parties = array_filter([
        'borrower' => ['Borrower', $customer?->full_name, 'I promise to pay back this loan within the agreed period.'],
        'guarantor' => $guarantor ? ['Guarantor', $guarantor->full_name, 'I stand behind this loan if the borrower cannot pay.'] : null,
        'official' => ['Chilimbitso official', $agreement->official?->full_name ?? auth()->user()->full_name, 'Signing for the lender.'],
    ]);
    $signedCount = collect(array_keys($parties))->filter(fn ($p) => $agreement->{$p . '_signature'})->count();
@endphp

<x-filament-panels::page>
<style>
.ch-agr { display: grid; gap: 1.5rem; }
@media (min-width: 1100px) { .ch-agr { grid-template-columns: minmax(0, 1fr) 320px; align-items: start; } }
.ch-agr-main { display: grid; gap: 1.25rem; min-width: 0; }

/* Stepper */
.ch-agr-steps { display: flex; gap: .5rem; padding: .4rem; border-radius: 1rem; background: #fff; outline: 1px solid var(--ch-line); box-shadow: var(--ch-shadow-card); }
.ch-agr-step { flex: 1; display: flex; align-items: center; gap: .6rem; padding: .65rem .8rem; border-radius: .75rem; font-size: .85rem; font-weight: 600; color: #64748b; background: none; border: 0; cursor: pointer; text-align: left; transition: background .2s var(--ch-ease), color .2s; }
.ch-agr-step:disabled { cursor: default; opacity: .6; }
.ch-agr-step:not(:disabled):hover { background: #f1f5f9; }
.ch-agr-step b { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; flex-shrink: 0; border-radius: 9999px; font-size: .8rem; background: #e2e8f0; color: #475569; }
.ch-agr-step.is-current { background: var(--ch-navy-950); color: #fff; }
.ch-agr-step.is-current b { background: var(--ch-orange); color: #fff; }
.ch-agr-step.is-done b { background: #dcfce7; color: #15803d; }
@media (max-width: 640px) { .ch-agr-step span { display: none; } .ch-agr-step { justify-content: center; } }

/* Cards */
.ch-agr-card { padding: 1.35rem 1.45rem; border-radius: 1.1rem; background: #fff; outline: 1px solid var(--ch-line); box-shadow: var(--ch-shadow-card); }
.ch-agr-card h3 { font-family: var(--ch-display); font-size: 1.05rem; font-weight: 800; letter-spacing: -.01em; color: var(--ch-navy-950); }
.ch-agr-card > p.ch-agr-lead { margin-top: .2rem; font-size: .85rem; color: #64748b; }
.ch-agr-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 1rem; }
.ch-agr-facts { display: grid; gap: .75rem 1.25rem; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); margin-bottom: 1.1rem; }
.ch-agr-facts div { display: grid; gap: .1rem; }
.ch-agr-facts span { font-size: .72rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #94a3b8; }
.ch-agr-facts strong { font-size: .92rem; font-weight: 600; color: #0f172a; }
.ch-agr-fields { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
.ch-agr-field { display: grid; gap: .3rem; }
.ch-agr-field label { font-size: .8rem; font-weight: 600; color: #334155; }
.ch-agr-field label i { font-style: normal; font-weight: 500; color: #94a3b8; }
.ch-agr-input { width: 100%; border-radius: .65rem; border: 1px solid #cbd5e1; background: #fff; padding: .6rem .75rem; font-size: .9rem; color: #0f172a; transition: border-color .15s, box-shadow .15s; }
.ch-agr-input:focus { outline: none; border-color: var(--ch-orange); box-shadow: 0 0 0 3px rgb(242 107 29 / .18); }
.ch-agr-err { font-size: .78rem; color: #dc2626; }

/* Choice cards (guarantor) */
.ch-agr-choices { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); }
.ch-agr-choice { display: flex; gap: .7rem; align-items: flex-start; padding: .8rem .9rem; border-radius: .85rem; border: 1.5px solid #e2e8f0; cursor: pointer; transition: border-color .15s, background .15s; }
.ch-agr-choice:hover { border-color: #cbd5e1; }
.ch-agr-choice.is-on { border-color: var(--ch-orange); background: rgb(242 107 29 / .05); }
.ch-agr-choice input { margin-top: .2rem; accent-color: var(--ch-orange); }
.ch-agr-choice strong { display: block; font-size: .9rem; color: #0f172a; }
.ch-agr-choice small { font-size: .78rem; color: #64748b; }

/* Collateral list */
.ch-agr-items { display: grid; gap: .5rem; margin-bottom: .9rem; }
.ch-agr-item { display: flex; align-items: center; gap: .75rem; padding: .6rem .8rem; border-radius: .75rem; background: #f8fafc; outline: 1px solid #eef2f7; }
.ch-agr-item p { flex: 1; min-width: 0; font-size: .88rem; font-weight: 600; color: #0f172a; }
.ch-agr-item p small { display: block; font-weight: 500; color: #64748b; }
.ch-agr-tag { font-size: .7rem; font-weight: 700; padding: .2rem .55rem; border-radius: 9999px; background: #e0e7ff; color: #3730a3; }
.ch-agr-tag.is-g { background: #fef3c7; color: #92400e; }
.ch-agr-empty { padding: 1rem; border-radius: .85rem; border: 1.5px dashed #cbd5e1; font-size: .85rem; color: #64748b; text-align: center; margin-bottom: .9rem; }
.ch-agr-add { display: grid; gap: .6rem; grid-template-columns: 140px 1fr 150px auto; align-items: start; }
@media (max-width: 760px) { .ch-agr-add { grid-template-columns: 1fr; } }

/* Requirement chips */
.ch-agr-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
.ch-agr-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .5rem .8rem; border-radius: 9999px; border: 1.5px solid #e2e8f0; font-size: .82rem; font-weight: 600; color: #475569; cursor: pointer; transition: all .15s; user-select: none; }
.ch-agr-chip input { position: absolute; opacity: 0; pointer-events: none; }
.ch-agr-chip svg { width: 1rem; height: 1rem; color: #cbd5e1; }
.ch-agr-chip.is-on { border-color: #86efac; background: #f0fdf4; color: #166534; }
.ch-agr-chip.is-on svg { color: #16a34a; }
.ch-agr-chip:focus-within { box-shadow: 0 0 0 3px rgb(242 107 29 / .25); }

/* Terms */
.ch-agr-gist { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 1.1rem; }
.ch-agr-gist div { padding: .95rem 1rem; border-radius: .9rem; background: #f8fafc; outline: 1px solid #eef2f7; }
.ch-agr-gist div.is-warn { background: #fff7ed; outline-color: #fed7aa; }
.ch-agr-gist span { font-size: .72rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; }
.ch-agr-gist .is-warn span { color: #c2410c; }
.ch-agr-gist strong { display: block; margin: .2rem 0 .15rem; font-family: var(--ch-display); font-size: 1.05rem; font-weight: 800; color: var(--ch-navy-950); }
.ch-agr-gist p { font-size: .82rem; color: #475569; line-height: 1.45; }
.ch-agr-terms { max-height: 22rem; overflow-y: auto; padding: 1.1rem 1.25rem; border-radius: .9rem; background: #fbfcfe; outline: 1px solid #eef2f7; font-size: .88rem; line-height: 1.65; color: #334155; }
.ch-agr-terms h4 { font-weight: 700; color: #0f172a; margin: 1rem 0 .3rem; }
.ch-agr-terms h4:first-child { margin-top: 0; }
.ch-agr-terms ul { list-style: disc; padding-left: 1.2rem; display: grid; gap: .3rem; }
.ch-agr-confirm { display: flex; gap: .7rem; align-items: flex-start; margin-top: 1.1rem; padding: .9rem 1rem; border-radius: .9rem; background: rgb(242 107 29 / .06); outline: 1px solid rgb(242 107 29 / .25); font-size: .88rem; color: #431407; cursor: pointer; }
.ch-agr-confirm input { margin-top: .2rem; width: 1.1rem; height: 1.1rem; accent-color: var(--ch-orange); flex-shrink: 0; }

/* Signature pads */
.ch-agr-pads { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
.ch-agr-pad { display: grid; gap: .6rem; padding: 1rem; border-radius: 1rem; background: #fff; outline: 1px solid var(--ch-line); box-shadow: var(--ch-shadow-card); }
.ch-agr-pad.is-signed { outline-color: #86efac; }
.ch-agr-pad header { display: flex; justify-content: space-between; align-items: flex-start; gap: .5rem; }
.ch-agr-pad header span { font-size: .72rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; }
.ch-agr-pad header strong { display: block; font-size: .98rem; color: #0f172a; }
.ch-agr-pad header p { font-size: .78rem; color: #64748b; }
.ch-agr-canvas { position: relative; height: 170px; border-radius: .8rem; background: #fff; border: 1.5px dashed #cbd5e1; touch-action: none; overflow: hidden; }
.ch-agr-canvas canvas { position: absolute; inset: 0; width: 100%; height: 100%; cursor: crosshair; }
.ch-agr-canvas .ch-agr-line { position: absolute; left: 1.25rem; right: 1.25rem; bottom: 2.2rem; border-bottom: 1.5px solid #e2e8f0; pointer-events: none; }
.ch-agr-canvas .ch-agr-x { position: absolute; left: 1.25rem; bottom: 2.4rem; font-size: 1.1rem; color: #cbd5e1; pointer-events: none; }
.ch-agr-canvas .ch-agr-hint { position: absolute; inset: 0; display: grid; place-items: center; font-size: .85rem; color: #94a3b8; pointer-events: none; transition: opacity .2s; }
.ch-agr-signed-img { height: 170px; display: grid; place-items: center; border-radius: .8rem; background: #f8fafc; }
.ch-agr-signed-img img { max-height: 150px; max-width: 100%; }
.ch-agr-pad footer { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-size: .78rem; color: #64748b; }
.ch-agr-ok { display: inline-flex; align-items: center; gap: .3rem; font-weight: 700; color: #15803d; }
.ch-agr-ok svg { width: 1rem; height: 1rem; }

/* Buttons */
.ch-agr-actions { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; }
.ch-agr-btn { display: inline-flex; align-items: center; gap: .45rem; padding: .7rem 1.15rem; border-radius: .75rem; font-size: .88rem; font-weight: 700; border: 0; cursor: pointer; text-decoration: none; white-space: nowrap; flex-shrink: 0; transition: transform .15s var(--ch-ease), box-shadow .15s, background .15s; }
.ch-agr-btn svg { width: 1.05rem; height: 1.05rem; }
.ch-agr-btn-primary { background: var(--ch-orange); color: #fff; box-shadow: 0 8px 18px -8px rgb(242 107 29 / .7); }
.ch-agr-btn-primary:hover { transform: translateY(-1px); background: #e25e12; }
.ch-agr-btn-primary:disabled { opacity: .45; cursor: not-allowed; transform: none; box-shadow: none; }
.ch-agr-btn-ghost { background: transparent; color: #475569; }
.ch-agr-btn-ghost:hover { background: #f1f5f9; }
.ch-agr-btn-soft { background: #f1f5f9; color: #0f172a; }
.ch-agr-btn-soft:hover { background: #e2e8f0; }
.ch-agr-btn-sm { padding: .45rem .75rem; font-size: .8rem; }
.ch-agr-btn-wa { background: #25d366; color: #073b1c; box-shadow: 0 8px 18px -8px rgb(37 211 102 / .7); }
.ch-agr-btn-wa:hover { transform: translateY(-1px); background: #1fbe5b; }
.ch-agr-btn-navy { background: var(--ch-navy-950); color: #fff; }
.ch-agr-btn-navy:hover { background: var(--ch-navy-800); }

/* Summary rail */
.ch-agr-rail { position: sticky; top: 5.5rem; display: grid; gap: 1rem; }
.ch-agr-summary { padding: 1.35rem; border-radius: 1.1rem; color: #fff; background: radial-gradient(380px 200px at 100% 0%, rgb(242 107 29 / .35), transparent 70%), var(--ch-navy-950); box-shadow: var(--ch-shadow-lift); }
.ch-agr-summary small { font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #fda56d; }
.ch-agr-summary h4 { font-family: var(--ch-display); font-size: 1.2rem; font-weight: 800; margin: .15rem 0 1rem; }
.ch-agr-summary dl { display: grid; gap: .55rem; }
.ch-agr-summary dl div { display: flex; justify-content: space-between; gap: 1rem; font-size: .85rem; }
.ch-agr-summary dt { color: #b8c4d8; }
.ch-agr-summary dd { font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; }
.ch-agr-summary .ch-agr-big { margin-top: .9rem; padding-top: .9rem; border-top: 1px solid rgb(255 255 255 / .12); }
.ch-agr-summary .ch-agr-big dd { font-family: var(--ch-display); font-size: 1.3rem; color: #fff; }
.ch-agr-progress { padding: 1rem 1.1rem; border-radius: 1rem; background: #fff; outline: 1px solid var(--ch-line); font-size: .82rem; color: #475569; }
.ch-agr-progress ol { display: grid; gap: .45rem; margin-top: .5rem; }
.ch-agr-progress li { display: flex; align-items: center; gap: .5rem; }
.ch-agr-progress li i { width: .55rem; height: .55rem; border-radius: 9999px; background: #cbd5e1; flex-shrink: 0; }
.ch-agr-progress li.is-on i { background: #22c55e; box-shadow: 0 0 0 3px #dcfce7; }

/* Done */
.ch-agr-done { text-align: center; padding: 2.5rem 1.5rem; }
.ch-agr-done-badge { width: 4.5rem; height: 4.5rem; margin: 0 auto 1rem; border-radius: 9999px; display: grid; place-items: center; background: #dcfce7; color: #16a34a; box-shadow: 0 0 0 10px #f0fdf4; animation: ch-agr-pop .5s var(--ch-ease); }
.ch-agr-done-badge svg { width: 2.2rem; height: 2.2rem; }
.ch-agr-done h3 { font-size: 1.45rem; }
.ch-agr-done p { max-width: 32rem; margin: .4rem auto 1.4rem; color: #64748b; font-size: .92rem; }
.ch-agr-done .ch-agr-actions { justify-content: center; }
.ch-agr-done-sigs { display: flex; justify-content: center; flex-wrap: wrap; gap: 1.25rem; margin: 1.5rem 0 0; }
.ch-agr-done-sigs figure { display: grid; gap: .25rem; justify-items: center; font-size: .75rem; color: #64748b; }
.ch-agr-done-sigs img { height: 56px; max-width: 160px; object-fit: contain; }
@keyframes ch-agr-pop { from { transform: scale(.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.ch-agr-enter { animation: ch-agr-in .35s var(--ch-ease); }
@keyframes ch-agr-in { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: reduce) { .ch-agr-enter, .ch-agr-done-badge { animation: none; } }

/* Dark */
.dark .ch-agr-steps, .dark .ch-agr-card, .dark .ch-agr-pad, .dark .ch-agr-progress { background: #111c2e; outline-color: rgb(255 255 255 / .08); }
.dark .ch-agr-card h3, .dark .ch-agr-facts strong, .dark .ch-agr-choice strong, .dark .ch-agr-item p, .dark .ch-agr-pad header strong, .dark .ch-agr-gist strong, .dark .ch-agr-terms h4 { color: #f1f5f9; }
.dark .ch-agr-step:not(:disabled):hover, .dark .ch-agr-btn-ghost:hover { background: rgb(255 255 255 / .06); }
.dark .ch-agr-step.is-current { background: var(--ch-orange); }
.dark .ch-agr-step.is-current b { background: #fff; color: #c2410c; }
.dark .ch-agr-input { background: #0b1424; border-color: #2b3a52; color: #f1f5f9; }
.dark .ch-agr-field label { color: #cbd5e1; }
.dark .ch-agr-item, .dark .ch-agr-gist div, .dark .ch-agr-terms, .dark .ch-agr-signed-img { background: #0b1424; outline-color: rgb(255 255 255 / .06); }
.dark .ch-agr-terms, .dark .ch-agr-gist p { color: #cbd5e1; }
.dark .ch-agr-gist div.is-warn { background: rgb(242 107 29 / .1); outline-color: rgb(242 107 29 / .3); }
.dark .ch-agr-choice, .dark .ch-agr-chip { border-color: #2b3a52; color: #cbd5e1; }
.dark .ch-agr-chip.is-on { background: rgb(34 197 94 / .12); border-color: rgb(34 197 94 / .5); color: #86efac; }
.dark .ch-agr-confirm { color: #fed7aa; }
.dark .ch-agr-btn-soft { background: rgb(255 255 255 / .08); color: #f1f5f9; }
.dark .ch-agr-done-badge { background: rgb(34 197 94 / .15); box-shadow: 0 0 0 10px rgb(34 197 94 / .06); }
</style>

@php
    $check = '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>';
@endphp

<div class="ch-agr">
    <div class="ch-agr-main">
        {{-- Stepper --}}
        <nav class="ch-agr-steps" aria-label="Agreement steps">
            @foreach ($steps as $n => $name)
                @php $isDone = $done || $step > $n; @endphp
                <button type="button" wire:click="goTo({{ $n }})" @disabled($done || $n > $step)
                    class="ch-agr-step {{ $step === $n ? 'is-current' : '' }} {{ $isDone ? 'is-done' : '' }}"
                    @if ($step === $n) aria-current="step" @endif>
                    <b>{!! $isDone ? $check : $n !!}</b><span>{{ $name }}</span>
                </button>
            @endforeach
        </nav>

        @unless ($canSign || $done)
            <div class="ch-agr-card" role="status">
                <h3>View only</h3>
                <p class="ch-agr-lead">Your role can read this agreement but not sign it. A credit officer, manager or cashier takes the borrower through signing.</p>
            </div>
        @endunless

        {{-- ================= Step 1: Particulars ================= --}}
        @if ($step === 1)
            <div class="ch-agr-main ch-agr-enter" wire:key="step-1">
                <section class="ch-agr-card">
                    <div class="ch-agr-card-head">
                        <div>
                            <h3>Borrower</h3>
                            <p class="ch-agr-lead" style="margin-top:.2rem;font-size:.85rem;color:#64748b">From the borrower's profile. Fill in the business details the contract asks for.</p>
                        </div>
                        <a class="ch-agr-btn ch-agr-btn-soft ch-agr-btn-sm" href="{{ \App\Filament\App\Resources\CustomerResource::getUrl('view', ['record' => $customer]) }}" target="_blank">Open profile</a>
                    </div>
                    <div class="ch-agr-facts">
                        <div><span>Name</span><strong>{{ $customer?->full_name }}</strong></div>
                        <div><span>NRC</span><strong>{{ $customer?->nrc }}</strong></div>
                        <div><span>Phone</span><strong>{{ $customer?->phone }}</strong></div>
                        <div><span>Address</span><strong>{{ $customer?->address }}</strong></div>
                    </div>
                    <div class="ch-agr-fields">
                        <div class="ch-agr-field">
                            <label for="biz-name">Business name</label>
                            <input id="biz-name" class="ch-agr-input" wire:model.blur="particulars.business_name" placeholder="e.g. Banda General Dealers" @disabled(! $canSign)>
                            @error('particulars.business_name') <p class="ch-agr-err">{{ $message }}</p> @enderror
                        </div>
                        <div class="ch-agr-field">
                            <label for="biz-loc">Business location</label>
                            <input id="biz-loc" class="ch-agr-input" wire:model.blur="particulars.business_location" placeholder="e.g. Stall 14, Sinda market" @disabled(! $canSign)>
                            @error('particulars.business_location') <p class="ch-agr-err">{{ $message }}</p> @enderror
                        </div>
                        <div class="ch-agr-field">
                            <label for="acct">Account number <i>· Zanaco or mobile money</i></label>
                            <input id="acct" class="ch-agr-input" wire:model.blur="particulars.account_number" inputmode="numeric" placeholder="Optional" @disabled(! $canSign)>
                        </div>
                    </div>
                </section>

                <section class="ch-agr-card">
                    <div class="ch-agr-card-head">
                        <div>
                            <h3>Guarantor</h3>
                            <p class="ch-agr-lead" style="margin-top:.2rem;font-size:.85rem;color:#64748b">
                                {{ $this->requiresGuarantor() ? 'This product needs a guarantor who signs alongside the borrower.' : 'Optional for this product, but the contract has room for one.' }}
                            </p>
                        </div>
                        @if ($canSign && ($guarantorList->isNotEmpty() || ! $this->requiresGuarantor()))
                            <button type="button" class="ch-agr-btn ch-agr-btn-soft ch-agr-btn-sm" wire:click="$toggle('addingGuarantor')">{{ $addingGuarantor ? 'Cancel' : '+ Add guarantor' }}</button>
                        @endif
                    </div>

                    @if ($guarantorList->isNotEmpty())
                        <div class="ch-agr-choices" role="radiogroup" aria-label="Guarantor">
                            @foreach ($guarantorList as $g)
                                <label class="ch-agr-choice {{ $guarantorId === $g->id ? 'is-on' : '' }}">
                                    <input type="radio" wire:model.live="guarantorId" value="{{ $g->id }}" @disabled(! $canSign)>
                                    <span><strong>{{ $g->full_name }}</strong><small>{{ ucfirst($g->relationship) }} · {{ $g->nrc }} · {{ $g->phone }}</small></span>
                                </label>
                            @endforeach
                            @unless ($this->requiresGuarantor())
                                <label class="ch-agr-choice {{ ! $guarantorId ? 'is-on' : '' }}">
                                    <input type="radio" wire:model.live="guarantorId" value="" @disabled(! $canSign)>
                                    <span><strong>No guarantor</strong><small>Leave the guarantor section blank</small></span>
                                </label>
                            @endunless
                        </div>
                        @error('guarantorId') <p class="ch-agr-err" style="margin-top:.5rem">{{ $message }}</p> @enderror
                    @elseif (! $addingGuarantor)
                        <div class="ch-agr-empty" style="margin-bottom:0">No guarantor on this loan. The guarantor section of the contract will stay blank.</div>
                    @endif

                    @if ($canSign && $addingGuarantor)
                        <div class="ch-agr-fields" style="margin-top:1rem">
                            <div class="ch-agr-field"><label>Full name</label><input class="ch-agr-input" wire:model="newGuarantor.full_name">@error('newGuarantor.full_name')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <div class="ch-agr-field"><label>NRC</label><input class="ch-agr-input" wire:model="newGuarantor.nrc" placeholder="123456/78/1">@error('newGuarantor.nrc')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <div class="ch-agr-field"><label>Phone</label><input class="ch-agr-input" wire:model="newGuarantor.phone" inputmode="tel" placeholder="0977 000 000">@error('newGuarantor.phone')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <div class="ch-agr-field"><label>Relationship to borrower</label><input class="ch-agr-input" wire:model="newGuarantor.relationship" placeholder="e.g. Brother">@error('newGuarantor.relationship')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <div class="ch-agr-field"><label>Address <i>· optional</i></label><input class="ch-agr-input" wire:model="newGuarantor.address"></div>
                            <div class="ch-agr-field" style="align-self:end"><button type="button" class="ch-agr-btn ch-agr-btn-navy" wire:click="addGuarantor" wire:loading.attr="disabled">Add guarantor</button></div>
                        </div>
                        @error('guarantorId') @if ($guarantorList->isEmpty()) <p class="ch-agr-err" style="margin-top:.5rem">{{ $message }}</p> @endif @enderror
                    @endif

                    @if ($guarantorId)
                        <div class="ch-agr-fields" style="margin-top:1rem">
                            <div class="ch-agr-field">
                                <label for="g-biz">Guarantor's business <i>· optional</i></label>
                                <input id="g-biz" class="ch-agr-input" wire:model.blur="particulars.guarantor_business" @disabled(! $canSign)>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="ch-agr-card">
                    <h3>Collateral</h3>
                    <p class="ch-agr-lead" style="margin:.2rem 0 1rem;font-size:.85rem;color:#64748b">Items pledged against the loan. Chilimbitso may collect them if the loan goes into default.</p>
                    @if ($items->isEmpty())
                        <div class="ch-agr-empty">No items pledged yet. Add each item the borrower or guarantor is putting up.</div>
                    @else
                        <div class="ch-agr-items">
                            @foreach ($items as $item)
                                <div class="ch-agr-item" wire:key="item-{{ $item->id }}">
                                    <span class="ch-agr-tag {{ $item->pledged_by === 'guarantor' ? 'is-g' : '' }}">{{ $item->pledged_by === 'guarantor' ? 'Guarantor' : 'Borrower' }}</span>
                                    <p>{{ $item->description }} <small>Worth about {{ $k($item->estimated_value) }}{{ $item->identifier ? ' · ' . $item->identifier : '' }}</small></p>
                                    @if ($canSign)
                                        <button type="button" class="ch-agr-btn ch-agr-btn-ghost ch-agr-btn-sm" wire:click="removeItem('{{ $item->id }}')" aria-label="Remove {{ $item->description }}">Remove</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if ($canSign)
                        <form class="ch-agr-add" wire:submit="addItem">
                            <select class="ch-agr-input" wire:model="newItem.pledged_by" aria-label="Pledged by">
                                <option value="borrower">Borrower</option>
                                <option value="guarantor">Guarantor</option>
                            </select>
                            <div><input class="ch-agr-input" wire:model="newItem.description" placeholder="Item, e.g. Hisense 43-inch TV" aria-label="Item">@error('newItem.description')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <div><input class="ch-agr-input" wire:model="newItem.estimated_value" inputmode="decimal" placeholder="Value (K)" aria-label="Estimated value in kwacha">@error('newItem.estimated_value')<p class="ch-agr-err">{{ $message }}</p>@enderror</div>
                            <button class="ch-agr-btn ch-agr-btn-soft" type="submit">Add item</button>
                        </form>
                    @endif
                </section>

                <section class="ch-agr-card">
                    <h3>Requirements checklist</h3>
                    <p class="ch-agr-lead" style="margin:.2rem 0 1rem;font-size:.85rem;color:#64748b">Tick what the borrower has brought. This is for your records and prints on the contract.</p>
                    <div class="ch-agr-chips">
                        @foreach ($requirements as $key => $label)
                            @php $on = in_array($key, $particulars['requirements'] ?? [], true); @endphp
                            <label class="ch-agr-chip {{ $on ? 'is-on' : '' }}">
                                <input type="checkbox" value="{{ $key }}" wire:model.live="particulars.requirements" @disabled(! $canSign)>
                                {!! $check !!} {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </section>

                @if ($canSign)
                    <div class="ch-agr-actions">
                        <a class="ch-agr-btn ch-agr-btn-ghost" href="{{ \App\Filament\App\Resources\LoanResource::getUrl('view', ['record' => $loan]) }}">Back to loan</a>
                        <button type="button" class="ch-agr-btn ch-agr-btn-primary" wire:click="saveParticulars" wire:loading.attr="disabled">
                            Continue to terms
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.14-3.76a.75.75 0 1 1 1-1.11l5.5 5a.75.75 0 0 1 0 1.11l-5.5 5a.75.75 0 1 1-1-1.11l4.14-3.76H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- ================= Step 2: Terms ================= --}}
        @if ($step === 2)
            <div class="ch-agr-main ch-agr-enter" wire:key="step-2">
                <section class="ch-agr-card">
                    <h3>Take the borrower through the terms</h3>
                    <p class="ch-agr-lead" style="margin:.2rem 0 1.1rem;font-size:.85rem;color:#64748b">Read each point aloud, in a language the borrower understands. The cards are the short version; the full text is below.</p>

                    <div class="ch-agr-gist">
                        <div><span>You receive</span><strong>{{ $k($f['principal']) }}</strong><p>Applied for {{ $k($f['applied']) }}.</p></div>
                        <div><span>You pay back</span><strong>{{ $k($f['total']) }}</strong><p>{{ $f['instalments'] }} {{ strtolower($f['frequency']) }} payments of about {{ $k($f['instalment']) }}, by {{ $f['to']?->format('j M Y') ?? 'the due date' }}.</p></div>
                        <div><span>Paying early</span><strong>Same total</strong><p>You may clear the loan any time, but the full {{ $k($f['total']) }} is still due.</p></div>
                        <div class="is-warn"><span>Miss {{ $svc::DEFAULT_DAYS }} days or a week</span><strong>Default</strong><p>The whole balance falls due and a {{ $svc::DEFAULT_FEE_PCT }}% default fee is added.</p></div>
                        <div class="is-warn"><span>After default</span><strong>Collateral</strong><p>Pledged items may be collected, and sold after {{ $svc::COLLATERAL_SALE_WORKING_DAYS }} working days if the balance isn't settled.</p></div>
                        @if ($guarantor)
                            <div class="is-warn"><span>Guarantor</span><strong>{{ $guarantor->full_name }}</strong><p>Becomes responsible for the loan if the borrower can't pay.</p></div>
                        @endif
                    </div>

                    <div class="ch-agr-terms" tabindex="0" aria-label="Full terms and conditions">
                        @include('agreements.partials.terms', ['f' => $f, 'svc' => $svc])
                    </div>

                    <label class="ch-agr-confirm">
                        <input type="checkbox" wire:model.live="termsExplained" @disabled(! $canSign)>
                        <span>I have explained every term to <strong>{{ $customer?->full_name }}</strong>{{ $guarantor ? ' and ' . $guarantor->full_name : '' }}, answered their questions, and they agree to sign.</span>
                    </label>
                    @error('termsExplained') <p class="ch-agr-err" style="margin-top:.5rem">{{ $message }}</p> @enderror
                </section>

                @if ($canSign)
                    <div class="ch-agr-actions">
                        <button type="button" class="ch-agr-btn ch-agr-btn-ghost" wire:click="goTo(1)">Back</button>
                        <button type="button" class="ch-agr-btn ch-agr-btn-primary" wire:click="confirmTerms" @disabled(! $termsExplained)>
                            Continue to signatures
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.14-3.76a.75.75 0 1 1 1-1.11l5.5 5a.75.75 0 0 1 0 1.11l-5.5 5a.75.75 0 1 1-1-1.11l4.14-3.76H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- ================= Step 3: Signatures ================= --}}
        @if ($step === 3)
            <div class="ch-agr-main ch-agr-enter" wire:key="step-3">
                <section class="ch-agr-card">
                    <h3>Signatures</h3>
                    <p class="ch-agr-lead" style="margin-top:.2rem;font-size:.85rem;color:#64748b">Hand the device to each person. They sign with a finger or the mouse, then tap <strong>Save signature</strong>. The agreement completes itself once everyone has signed.</p>
                </section>

                <div class="ch-agr-pads">
                    @foreach ($parties as $party => [$role, $name, $promise])
                        @php $sig = $agreement->{$party . '_signature'}; $at = $agreement->{$party . '_signed_at'}; @endphp
                        <article class="ch-agr-pad {{ $sig ? 'is-signed' : '' }}" wire:key="pad-{{ $party }}-{{ $sig ? 'signed' : 'open' }}">
                            <header>
                                <div><span>{{ $role }}</span><strong>{{ $name }}</strong><p>{{ $promise }}</p></div>
                                @if ($sig) <span class="ch-agr-ok">{!! $check !!} Signed</span> @endif
                            </header>

                            @if ($sig)
                                <div class="ch-agr-signed-img"><img src="{{ $sig }}" alt="Signature of {{ $name }}"></div>
                                <footer>
                                    <span>{{ $at?->timezone($loan->tenant?->timezone ?? 'Africa/Lusaka')->format('j M Y, H:i') }}</span>
                                    @if ($canSign)<button type="button" class="ch-agr-btn ch-agr-btn-ghost ch-agr-btn-sm" wire:click="clearSignature('{{ $party }}')">Redo</button>@endif
                                </footer>
                            @elseif ($canSign)
                                <div x-data="{
                                        drawing: false, empty: true, ctx: null, last: null,
                                        init() {
                                            const c = this.$refs.canvas, r = c.getBoundingClientRect(), d = window.devicePixelRatio || 1;
                                            c.width = r.width * d; c.height = r.height * d;
                                            this.ctx = c.getContext('2d');
                                            this.ctx.scale(d, d);
                                            this.ctx.lineCap = 'round'; this.ctx.lineJoin = 'round';
                                            this.ctx.strokeStyle = '#0f1f38'; this.ctx.lineWidth = 2.4;
                                        },
                                        pos(e) { const r = this.$refs.canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; },
                                        start(e) { this.drawing = true; this.last = this.pos(e); this.$refs.canvas.setPointerCapture(e.pointerId); this.dot(this.last); },
                                        dot(p) { this.ctx.beginPath(); this.ctx.arc(p.x, p.y, 1.2, 0, Math.PI * 2); this.ctx.fillStyle = '#0f1f38'; this.ctx.fill(); this.empty = false; },
                                        move(e) {
                                            if (!this.drawing) return;
                                            const p = this.pos(e), w = Math.max(1.4, 3.2 - Math.hypot(p.x - this.last.x, p.y - this.last.y) / 12);
                                            this.ctx.lineWidth = w;
                                            this.ctx.beginPath(); this.ctx.moveTo(this.last.x, this.last.y); this.ctx.lineTo(p.x, p.y); this.ctx.stroke();
                                            this.last = p; this.empty = false;
                                        },
                                        end() { this.drawing = false; },
                                        clear() { const c = this.$refs.canvas; this.ctx.clearRect(0, 0, c.width, c.height); this.empty = true; },
                                        save() { if (!this.empty) $wire.sign('{{ $party }}', this.$refs.canvas.toDataURL('image/png')); }
                                    }">
                                    <div class="ch-agr-canvas" wire:ignore>
                                        <span class="ch-agr-line"></span><span class="ch-agr-x">×</span>
                                        <span class="ch-agr-hint" :style="empty ? '' : 'opacity:0'">Sign here</span>
                                        <canvas x-ref="canvas" role="img" aria-label="Signature box for {{ $name }}"
                                            @pointerdown.prevent="start($event)" @pointermove.prevent="move($event)"
                                            @pointerup="end()" @pointerleave="end()" @pointercancel="end()"></canvas>
                                    </div>
                                    @error("signature.{$party}") <p class="ch-agr-err" style="margin-top:.4rem">{{ $message }}</p> @enderror
                                    <footer style="margin-top:.6rem">
                                        <button type="button" class="ch-agr-btn ch-agr-btn-ghost ch-agr-btn-sm" @click="clear()" :disabled="empty">Clear</button>
                                        <button type="button" class="ch-agr-btn ch-agr-btn-primary ch-agr-btn-sm" @click="save()" :disabled="empty" wire:loading.attr="disabled" wire:target="sign">Save signature</button>
                                    </footer>
                                </div>
                            @else
                                <div class="ch-agr-signed-img" style="color:#94a3b8;font-size:.85rem">Not signed yet</div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="ch-agr-actions">
                    <button type="button" class="ch-agr-btn ch-agr-btn-ghost" wire:click="goTo(2)">Back to terms</button>
                    <span style="font-size:.85rem;color:#64748b">{{ $signedCount }} of {{ count($parties) }} signed</span>
                </div>
            </div>
        @endif

        {{-- ================= Done ================= --}}
        @if ($step === 4)
            <section class="ch-agr-card ch-agr-done ch-agr-enter" wire:key="step-4">
                <div class="ch-agr-done-badge">{!! $check !!}</div>
                <h3>Agreement signed</h3>
                <p>
                    {{ $agreement->reference }} was signed on {{ $agreement->completed_at?->timezone($loan->tenant?->timezone ?? 'Africa/Lusaka')->format('j M Y \a\t H:i') }}.
                    Print a copy for {{ $customer?->first_name }}{{ $guarantor ? ' and ' . $guarantor->full_name : '' }}, and keep one on file.
                </p>
                <div class="ch-agr-actions">
                    <a class="ch-agr-btn ch-agr-btn-primary" href="{{ route('agreements.show', $loan) }}" target="_blank">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 2.75C5 1.78 5.78 1 6.75 1h6.5c.97 0 1.75.78 1.75 1.75v3.55l.39.02A2.75 2.75 0 0 1 18 9.05v4.2A1.75 1.75 0 0 1 16.25 15H15v2.25c0 .97-.78 1.75-1.75 1.75h-6.5C5.78 19 5 18.22 5 17.25V15H3.75A1.75 1.75 0 0 1 2 13.25v-4.2a2.75 2.75 0 0 1 2.61-2.73L5 6.3V2.75ZM13.5 6.13V2.75a.25.25 0 0 0-.25-.25h-6.5a.25.25 0 0 0-.25.25v3.38a41.5 41.5 0 0 1 7 0Zm-7 6.12v5c0 .14.11.25.25.25h6.5c.14 0 .25-.11.25-.25v-5a.25.25 0 0 0-.25-.25h-6.5a.25.25 0 0 0-.25.25Z" clip-rule="evenodd"/></svg>
                        Print or save PDF
                    </a>
                    @foreach (array_filter(['borrower' => $customer?->phone, 'guarantor' => $guarantor?->phone]) as $to => $phone)
                        @if ($svc::whatsappNumber($phone))
                            <a class="ch-agr-btn ch-agr-btn-wa" href="{{ route('agreements.whatsapp', ['loan' => $loan, 'to' => $to]) }}" target="_blank" rel="noopener">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.5-.3Z"/></svg>
                                Send to {{ $to === 'guarantor' ? 'guarantor' : $customer?->first_name }} on WhatsApp
                            </a>
                        @endif
                    @endforeach
                    <a class="ch-agr-btn ch-agr-btn-soft" href="{{ \App\Filament\App\Resources\LoanResource::getUrl('view', ['record' => $loan]) }}">
                        {{ $loan->status === 'pending_disbursement' ? 'Back to loan · ready to disburse' : 'Back to loan' }}
                    </a>
                </div>
                <p style="margin:.9rem auto 0;font-size:.8rem;color:#94a3b8">WhatsApp opens with the message written. The link to the signed copy works for {{ $svc::SHARE_DAYS }} days.</p>
                <div class="ch-agr-done-sigs">
                    @foreach ($parties as $party => [$role, $name])
                        @if ($agreement->{$party . '_signature'})
                            <figure><img src="{{ $agreement->{$party . '_signature'} }}" alt="Signature of {{ $name }}"><figcaption>{{ $role }} · {{ $name }}</figcaption></figure>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Summary rail --}}
    <aside class="ch-agr-rail">
        <div class="ch-agr-summary">
            <small>{{ $loan->product?->name }} · {{ $agreement->reference }}</small>
            <h4>{{ $customer?->full_name }}</h4>
            <dl>
                <div><dt>Applied for</dt><dd>{{ $k($f['applied']) }}</dd></div>
                <div><dt>Loan amount</dt><dd>{{ $k($f['principal']) }}</dd></div>
                <div><dt>Repayments</dt><dd>{{ $f['instalments'] }} × {{ $k($f['instalment']) }}</dd></div>
                <div><dt>Frequency</dt><dd>{{ $f['frequency'] }}</dd></div>
                <div><dt>Runs</dt><dd>{{ $f['from']?->format('j M') ?? 'On disbursement' }} – {{ $f['to']?->format('j M Y') ?? '—' }}</dd></div>
                <div><dt>Loan officer</dt><dd>{{ $f['officer'] ?? '—' }}</dd></div>
            </dl>
            <dl class="ch-agr-big"><div><dt>Total to repay</dt><dd>{{ $k($f['total']) }}</dd></div></dl>
        </div>
        <div class="ch-agr-progress">
            <strong style="color:inherit">Progress</strong>
            <ol>
                <li class="{{ filled($agreement->particulars['business_location'] ?? null) ? 'is-on' : '' }}"><i></i>Particulars confirmed</li>
                <li class="{{ $agreement->terms_explained ? 'is-on' : '' }}"><i></i>Terms explained</li>
                @foreach ($parties as $party => [$role])
                    <li class="{{ $agreement->{$party . '_signature'} ? 'is-on' : '' }}"><i></i>{{ $role }} signed</li>
                @endforeach
            </ol>
        </div>
    </aside>
</div>
</x-filament-panels::page>
