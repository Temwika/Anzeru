{{-- Chilimbitso individual loan terms, version {{ $svc::TERMS_VERSION }}. Wording follows the paper contract. --}}
<h4>Loan repayment terms</h4>
<p>The borrower agrees to repay the loan amount in instalments or as a bulk payment, on the following schedule:</p>
<ul>
    <li><strong>Repayment frequency:</strong> {{ $f['frequency'] }} payments of {{ $svc::kwacha($f['instalment']) }}.</li>
    <li><strong>Repayment period:</strong> {{ $f['term'] }} {{ $f['term'] === 1 ? $f['unit'] : $f['units'] }}{{ $f['to'] ? ', ending ' . $f['to']->format('j F Y') : '' }}.</li>
    <li><strong>Total repayable:</strong> {{ $svc::kwacha($f['total']) }}, being the loan amount of {{ $svc::kwacha($f['principal']) }} and charges of {{ $svc::kwacha($f['cost']) }}.</li>
</ul>

<h4>Note</h4>
<ul>
    <li>The borrower shall pay an agreed amount each {{ $f['unit'] }}, with the option to make bulk payments towards the loan.</li>
    <li>The borrower is at liberty to close the loan at any time, with no interference from the organisation and no reduction of interest for the days of the loan term not used.</li>
    <li>If the borrower decides to close the loan before the end of the loan term, the borrower shall still pay the same amount regardless of the early closure.</li>
    <li>The interest can only be reduced if it is the company that decides to cut the loan short because of an emergency or other unforeseen situation.</li>
    <li>The borrower understands that timely payments are essential to fulfilling their loan obligations.</li>
    <li>Any changes to the repayment schedule must be mutually agreed upon by both parties.</li>
</ul>

<h4>Collateral</h4>
<p>Collateral pledged by the borrower shall be collected by Chilimbitso Money Lending if the client fails to make payments within the agreed period, and that will be considered a default.</p>

<h4>Collateral processing</h4>
<p>If the borrower fails to settle, or to show commitment towards the balance, within five ({{ $svc::COLLATERAL_SALE_WORKING_DAYS }}) working days after the collection of collateral, the company will sell the collateral to settle the outstanding balance.</p>

<h4>Default</h4>
<p>If for any reason the borrower fails to make any payment for three ({{ $svc::DEFAULT_DAYS }}) days or for an entire week, it shall be considered a default. The company will demand that the borrower pay the total outstanding balance in full; failing that, the company will be at liberty to collect the collateral pledged by the borrower, and the borrower shall be charged a {{ $svc::DEFAULT_FEE_PCT }}% default fee.</p>
<ul>
    <li><strong>Default fee:</strong> this fee will be added to the unpaid balance of the loan, and it will be part of the outstanding balance to be paid back.</li>
    <li><strong>Guarantor:</strong> a guarantor shall bear responsibility for the loan when the borrower faces difficulties in loan repayment or defaults.</li>
</ul>

<h4>Responsibility</h4>
<p>I will take this loan as my responsibility and ensure that I pay according to the agreement made in this form.</p>
