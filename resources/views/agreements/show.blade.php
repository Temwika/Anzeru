@php
    $k = fn ($v) => $svc::kwacha((float) $v);
    $c = $loan->customer;
    $g = $agreement->guarantor;
    $p = $agreement->particulars ?? [];
    $tz = $loan->tenant?->timezone ?? 'Africa/Lusaka';
    $blank = '<span class="blank"></span>';
    $val = fn ($v) => filled($v) ? e($v) : $blank;
    $date = fn ($d) => $d ? $d->format('d / m / Y') : '<span class="blank short"></span>';
    $borrowerItems = $items->where('pledged_by', '!=', 'guarantor')->values();
    $guarantorItems = $items->where('pledged_by', 'guarantor')->values();
    $sig = fn ($data, $alt) => $data ? '<img class="sig" src="' . e($data) . '" alt="' . e($alt) . '">' : '<span class="blank sigline"></span>';
    $official = $agreement->official?->full_name;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loan agreement {{ $agreement->reference }} · {{ $c?->full_name }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<style>
  @page { size: A4; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #e9edf3; color: #1d2433; font: 10.5pt/1.5 Georgia, "Times New Roman", serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .toolbar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 1.25rem; background: #0a1628; color: #fff; font: 600 14px/1.3 system-ui, sans-serif; }
  .toolbar .status { display: inline-flex; align-items: center; gap: .5rem; }
  .toolbar .dot { width: .6rem; height: .6rem; border-radius: 50%; background: #f59e0b; }
  .toolbar .dot.ok { background: #22c55e; }
  .toolbar a, .toolbar button { font: inherit; color: #fff; text-decoration: none; padding: .55rem 1rem; border-radius: .6rem; border: 0; cursor: pointer; background: rgb(255 255 255 / .1); }
  .toolbar button.primary { background: #f26b1d; }
  .toolbar a.wa { background: #25d366; color: #073b1c; }
  .page { position: relative; width: 210mm; min-height: 297mm; margin: 1.25rem auto; padding: 14mm 18mm 22mm; background: #fff; box-shadow: 0 10px 30px -12px rgb(10 22 40 / .35); overflow: hidden; page-break-after: always; break-after: page; }
  .page:last-child { page-break-after: auto; break-after: auto; }
  .page::before { content: ""; position: absolute; inset: 0; background: url("{{ asset('images/chilimbitso-mark.png') }}") no-repeat 18% 78% / 95mm; opacity: .07; pointer-events: none; }
  .page::after { content: "CHILIMBITSO"; position: absolute; top: 46%; left: 50%; transform: translate(-50%, -50%) rotate(-32deg); font: 800 64pt/1 system-ui, sans-serif; letter-spacing: .06em; color: #8a5a3c; opacity: .06; pointer-events: none; white-space: nowrap; }
  .page > * { position: relative; z-index: 1; }
  .head { display: flex; justify-content: space-between; gap: 8mm; font: 8.5pt/1.45 Georgia, serif; color: #1f3b70; padding-bottom: 3mm; border-bottom: 1.5px solid #1d2433; }
  .head b { font-weight: 700; }
  .head .right { text-align: right; }
  .foot { position: absolute; left: 18mm; right: 18mm; bottom: 10mm; display: flex; justify-content: space-between; padding-top: 2.5mm; border-top: 2px solid #1d2433; font: italic 600 9pt/1 system-ui, sans-serif; color: #2f5fb3; }
  .title { text-align: center; margin: 7mm 0 4mm; }
  .title h1 { margin: 0; font: 700 17pt/1.2 Georgia, serif; letter-spacing: .02em; }
  .brand { display: inline-flex; align-items: center; gap: 4mm; margin: 4mm 0 2mm; }
  .brand img { width: 20mm; height: 20mm; }
  .brand strong { display: block; font: 800 17pt/1 system-ui, sans-serif; color: #5b3a29; letter-spacing: .02em; text-align: left; }
  .brand small { display: block; font: 700 7pt/1.4 system-ui, sans-serif; color: #5b3a29; text-align: left; }
  .script { font: italic 14pt/1 "Brush Script MT", "Segoe Script", cursive; }
  .rule { border: 0; border-top: 1.5px solid #1d2433; margin: 4mm 0; }
  .ref { font: 8.5pt system-ui, sans-serif; color: #64748b; text-align: center; margin-top: -2mm; }
  p { margin: 0 0 3mm; }
  .lead { font-size: 12pt; line-height: 1.9; }
  .between { font: 700 9pt/1.4 Georgia, serif; text-transform: uppercase; margin: 5mm 0 6mm; }
  table.form { width: 100%; border-collapse: collapse; margin-bottom: 5mm; font-size: 10pt; }
  table.form th { background: #70ad47; color: #111; text-align: left; font: 700 10pt/1.3 Calibri, system-ui, sans-serif; padding: 1.6mm 2.5mm; border: 1px solid #a9d18e; }
  table.form td { padding: 1.4mm 2.5mm; border: 1px solid #a9d18e; width: 50%; vertical-align: middle; }
  table.form tr:nth-child(even) td { background: rgb(226 239 218 / .75); }
  table.form tr.sub td { background: #e2efda; font: 700 10pt Calibri, system-ui, sans-serif; }
  table.form td.v { font-family: system-ui, sans-serif; font-weight: 600; color: #0f172a; }
  .blank { display: inline-block; min-width: 40mm; border-bottom: 1px dotted #64748b; height: 1em; vertical-align: baseline; }
  .blank.short { min-width: 22mm; }
  .blank.sigline { min-width: 55mm; }
  .fill { font-family: system-ui, sans-serif; font-weight: 700; color: #0f172a; border-bottom: 1px dotted #64748b; padding: 0 1mm; }
  ul.arrow { list-style: none; padding: 0; margin: 0 0 3mm; }
  ul.arrow li { position: relative; padding-left: 6mm; margin-bottom: 1.5mm; }
  ul.arrow li::before { content: "➢"; position: absolute; left: 0; }
  .terms h4 { font: 700 10.5pt Georgia, serif; margin: 4mm 0 1.5mm; }
  .terms ul { list-style: none; padding: 0; margin: 0 0 2mm; }
  .terms ul li { position: relative; padding-left: 6mm; margin-bottom: 1.2mm; text-align: justify; }
  .terms ul li::before { content: "➢"; position: absolute; left: 0; }
  .terms p { text-align: justify; }
  .tc-title { text-align: center; font: 700 13pt/1 Calibri, system-ui, sans-serif; color: #2f5fb3; margin: 4mm 0; }
  ul.arrow.checklist li::before { content: "☐"; }
  ul.arrow.checklist li.on::before { content: "☑"; color: #15803d; }
  .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 8mm 10mm; margin-top: 8mm; }
  .signs .box { display: grid; gap: 1mm; }
  .signs .box span { font-size: 9pt; color: #475569; }
  .signs .box strong { font: 600 10.5pt system-ui, sans-serif; }
  img.sig { height: 16mm; max-width: 60mm; object-fit: contain; object-position: left bottom; border-bottom: 1px solid #1d2433; display: block; }
  img.sig.mini { height: 7mm; max-width: 28mm; border: 0; display: inline-block; vertical-align: middle; }
  .stamp { margin-top: 8mm; padding: 3mm 4mm; border: 1.5px solid #16a34a; border-radius: 2mm; font: 9pt/1.5 system-ui, sans-serif; color: #166534; background: rgb(240 253 244 / .8); }
  .stamp.pending { border-color: #f59e0b; color: #92400e; background: rgb(255 251 235 / .8); }
  @media print {
    body { background: #fff; }
    .toolbar { display: none; }
    .page { margin: 0; box-shadow: none; }
  }
  @media screen and (max-width: 820px) {
    .page { width: 100%; min-height: auto; padding: 8mm 6mm 22mm; margin: 0 0 .75rem; }
    .head { flex-direction: column; } .head .right { text-align: left; }
  }
</style>
</head>
<body>

<div class="toolbar">
    <span class="status">
        <span class="dot {{ $agreement->isComplete() ? 'ok' : '' }}"></span>
        {{ $agreement->reference }} · {{ $agreement->isComplete() ? 'Signed ' . $agreement->completed_at->timezone($tz)->format('j M Y') : 'Draft, not yet signed' }}
    </span>
    <span style="display:flex;gap:.5rem">
        @if ($backUrl)<a href="{{ $backUrl }}">Back</a>@endif
        @if ($canShare ?? false)
            <a class="wa" href="{{ route('agreements.whatsapp', ['loan' => $loan, 'to' => 'borrower']) }}" target="_blank" rel="noopener">Send on WhatsApp</a>
        @endif
        <button type="button" class="primary" onclick="window.print()">{{ $backUrl ? 'Print or save as PDF' : 'Download PDF' }}</button>
    </span>
</div>

@php
    $header = '<header class="head"><div>'
        . '<div>Official’s Signature: ' . ($agreement->official_signature ? '<img class="sig mini" src="' . e($agreement->official_signature) . '" alt="Official signature">' : '<span class="blank short"></span>') . '</div>'
        . '<div>Disbursement Date: ' . $date($loan->disbursed_on) . '</div>'
        . '<div>Loan due Date: ' . $date($f['to']) . '</div>'
        . '<div>Loan Officer: ' . $val($f['officer']) . '</div>'
        . '</div><div class="right">'
        . ($f['address'] ? '<div><b>Address:</b> ' . e($f['address']) . '</div>' : '')
        . ($f['phones'] ? '<div><b>Phone:</b> ' . e($f['phones']) . '</div>' : '')
        . ($f['email'] ? '<div>E-mail: ' . e($f['email']) . '</div>' : '')
        . '</div></header>';
    $footer = fn ($n) => '<footer class="foot"><span>' . e($f['lender']) . '</span><span>©' . now()->year . '</span><span>Page ' . $n . '</span></footer>';
@endphp

{{-- Page 1: parties --}}
<section class="page">
    {!! $header !!}
    <hr class="rule" style="margin-top:6mm">
    <div class="title">
        <h1>{{ strtoupper($f['lender']) }}</h1>
        <div class="brand">
            <img src="{{ asset('images/chilimbitso-mark.png') }}" alt="">
            <span><strong>CHILIMBITSO</strong><small>LOANS</small><small style="font-weight:600">{{ $f['tagline'] }}</small></span>
        </div>
        <div class="script">Individual Loans</div>
    </div>
    <p class="ref">Agreement {{ $agreement->reference }} · Loan {{ $loan->loan_number }} · {{ $loan->product?->name }}</p>
    <hr class="rule">

    <p class="lead">This Loan (“Agreement”) is made and effective from <span class="fill">{!! $date($f['from']) !!}</span> (Date) to <span class="fill">{!! $date($f['to']) !!}</span> (Date),</p>
    <p class="between">Between: {{ $f['lender'] }} (“hereto referred to as lender”) and;</p>

    <table class="form">
        <tr><th>Client’s Details</th><th>Particulars</th></tr>
        <tr><td>Name</td><td class="v">{!! $val($c?->full_name) !!}</td></tr>
        <tr><td>Address</td><td class="v">{!! $val($c?->address) !!}</td></tr>
        <tr><td>Business name</td><td class="v">{!! $val($p['business_name'] ?? null) !!}</td></tr>
        <tr><td>Business location</td><td class="v">{!! $val($p['business_location'] ?? null) !!}</td></tr>
        <tr><td>NRC</td><td class="v">{!! $val($c?->nrc) !!}</td></tr>
        <tr><td>Phone number</td><td class="v">{!! $val($c?->phone) !!}</td></tr>
        <tr><td>Signature</td><td>{!! $agreement->borrower_signature ? '<img class="sig mini" src="' . e($agreement->borrower_signature) . '" alt="Borrower signature">' : '' !!}</td></tr>
        <tr><td>A/C Number</td><td class="v">{!! $val($p['account_number'] ?? null) !!}</td></tr>
        <tr class="sub"><td>Guarantor’s</td><td>Particulars</td></tr>
        <tr><td>Name</td><td class="v">{!! $val($g?->full_name) !!}</td></tr>
        <tr><td>Address</td><td class="v">{!! $val($g?->address) !!}</td></tr>
        <tr><td>Business</td><td class="v">{!! $val($p['guarantor_business'] ?? null) !!}</td></tr>
        <tr><td>NRC</td><td class="v">{!! $val($g?->nrc) !!}</td></tr>
        <tr><td>Phone number</td><td class="v">{!! $val($g?->phone) !!}</td></tr>
        <tr><td>Signature</td><td>{!! $agreement->guarantor_signature ? '<img class="sig mini" src="' . e($agreement->guarantor_signature) . '" alt="Guarantor signature">' : '' !!}</td></tr>
    </table>
    {!! $footer(1) !!}
</section>

{{-- Page 2: promise, collateral, repayment --}}
<section class="page">
    {!! $header !!}
    <p class="lead" style="margin-top:6mm">I <span class="fill">{{ $c?->full_name }}</span> promise to pay back this Loan to the lender within the agreed period, the sum of <span class="fill">{{ $k($f['total']) }}</span></p>
    <ul class="arrow">
        <li>Applied amount: <span class="fill">{{ $k($f['applied']) }}</span> · Amount approved: <span class="fill">{{ $k($f['principal']) }}</span></li>
        <li><strong>Responsibility:</strong> I will take this loan as my responsibility to ensure that I pay according to the agreement made in this form.</li>
    </ul>
    <hr class="rule">
    <p><strong>Collaterals</strong></p>
    <table class="form">
        <tr><th>Client’s Items</th><th>Particulars</th></tr>
        <tr class="sub"><td style="text-align:center">Name</td><td class="v">{{ $c?->full_name }}</td></tr>
        @for ($i = 0; $i < max(6, $borrowerItems->count()); $i++)
            @php $it = $borrowerItems[$i] ?? null; @endphp
            <tr><td>Item {{ $i + 1 }}</td><td class="v">{!! $it ? e($it->description) . ' <span style="font-weight:400;color:#475569">· ' . $k($it->estimated_value) . '</span>' : '' !!}</td></tr>
        @endfor
        <tr class="sub"><td>Guarantor’s</td><td>Particulars</td></tr>
        <tr><td style="text-align:center">Name</td><td class="v">{{ $g?->full_name }}</td></tr>
        @for ($i = 0; $i < max(2, $guarantorItems->count()); $i++)
            @php $it = $guarantorItems[$i] ?? null; @endphp
            <tr><td>Item {{ $i + 1 }}</td><td class="v">{!! $it ? e($it->description) . ' <span style="font-weight:400;color:#475569">· ' . $k($it->estimated_value) . '</span>' : '' !!}</td></tr>
        @endfor
    </table>
    <hr class="rule">
    <div class="tc-title">Terms and Conditions (T’s &amp; C’s)</div>
    <hr class="rule">
    <div class="terms">
        <h4>Loan repayment terms</h4>
        <p>The borrower agrees to repay the loan amount in instalments or bulk payment, with the following repayment schedule:</p>
        <ul>
            <li>Repayment frequency: {{ $f['frequency'] }} payments of {{ $k($f['instalment']) }}.</li>
            <li>Repayment period: {{ $f['term'] }} {{ $f['term'] === 1 ? $f['unit'] : $f['units'] }} ({{ $f['instalments'] }} instalments).</li>
        </ul>
    </div>
    {!! $footer(2) !!}
</section>

{{-- Page 3: full terms --}}
<section class="page">
    {!! $header !!}
    <div class="terms" style="margin-top:5mm">
        @include('agreements.partials.terms', ['f' => $f, 'svc' => $svc])
    </div>
    {!! $footer(3) !!}
</section>

{{-- Page 4: requirements and signatures --}}
<section class="page">
    {!! $header !!}
    <p style="margin-top:7mm"><strong>REQUIREMENTS</strong></p>
    <ul class="arrow checklist">
        @foreach ($requirements as $key => $label)
            <li class="{{ in_array($key, $p['requirements'] ?? [], true) ? 'on' : '' }}">{{ $label }}</li>
        @endforeach
    </ul>

    <div class="signs">
        <div class="box"><span>Official’s name</span><strong>{!! $val($official) !!}</strong></div>
        <div class="box"><span>Official’s signature</span>{!! $sig($agreement->official_signature, 'Official signature') !!}</div>
        <div class="box"><span>Borrower name</span><strong>{!! $val($c?->full_name) !!}</strong></div>
        <div class="box"><span>Borrower signature</span>{!! $sig($agreement->borrower_signature, 'Borrower signature') !!}</div>
        @if ($g)
            <div class="box"><span>Guarantor name</span><strong>{{ $g->full_name }}</strong></div>
            <div class="box"><span>Guarantor signature</span>{!! $sig($agreement->guarantor_signature, 'Guarantor signature') !!}</div>
        @endif
        <div class="box"><span>Loan due date</span><strong>{!! $date($f['to']) !!}</strong></div>
    </div>

    @if ($agreement->isComplete())
        <div class="stamp">
            <strong>Signed electronically.</strong>
            Borrower {{ $agreement->borrower_signed_at?->timezone($tz)->format('j M Y H:i') }}
            @if ($agreement->guarantor_signed_at) · Guarantor {{ $agreement->guarantor_signed_at->timezone($tz)->format('j M Y H:i') }} @endif
            · Official {{ $agreement->official_signed_at?->timezone($tz)->format('j M Y H:i') }}.
            Terms version {{ $agreement->terms_version }}. Reference {{ $agreement->reference }}.
        </div>
    @else
        <div class="stamp pending"><strong>Draft.</strong> This agreement has not been signed by everyone yet.</div>
    @endif
    {!! $footer(4) !!}
</section>
</body>
</html>
