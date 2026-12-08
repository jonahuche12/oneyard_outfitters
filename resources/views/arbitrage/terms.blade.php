<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Partnership Terms — Oneyard Outfitters</title>
<style>
*,*::before,*::after{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
body{margin:0;background:#f1f5f9;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;font-size:16px;color:#334155;line-height:1.7;overflow-wrap:break-word}
.topbar{background:#fff;border-bottom:1px solid #e2e8f0}
.topbar-inner{max-width:820px;margin:0 auto;padding:14px 16px;display:flex;align-items:center;gap:12px}
.topbar img{height:40px;width:auto;max-width:170px;object-fit:contain;display:block}
.topbar span{font-size:13px;font-weight:600;color:#64748b}
main{max-width:820px;margin:0 auto;padding:20px 12px 40px}
article{background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 1px 2px rgba(15,23,42,.05);overflow:hidden}
.hero{background:#0f172a;background:linear-gradient(135deg,#020617 0%,#0f172a 55%,#102a43 100%);color:#fff;padding:24px 20px}
.eyebrow{display:inline-block;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.1);border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#e2e8f0}
h1{font-size:26px;line-height:1.25;letter-spacing:-.02em;color:#fff;margin:12px 0 4px}
.note{margin:0;color:#94a3b8;font-size:13px}
.body{padding:8px 20px 28px}
h2{font-size:17px;line-height:1.35;color:#0f172a;margin:26px 0 6px;padding-top:20px;border-top:1px solid #f1f5f9}
h2:first-of-type{border-top:0;padding-top:12px}
p{margin:0 0 12px}
.draft{background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:10px;padding:12px 14px;font-size:14px;margin:18px 0 0}
@media (min-width:640px){
  main{padding:32px 16px 56px}
  .hero{padding:32px 32px}
  .body{padding:8px 32px 36px}
  h1{font-size:30px}
}
@media print{
  body{background:#fff}
  .topbar{display:none}
  main{padding:0;max-width:none}
  article{border:0;box-shadow:none;border-radius:0}
  .hero{background:#fff;color:#0f172a;padding:0 0 12px}
  h1{color:#0f172a}
  .eyebrow{display:none}
  .note{color:#475569}
}
</style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters">
        <span>Partnership programme</span>
    </div>
</header>
<main><article>
@php $version = (string) config('arbitrage.terms_version'); @endphp
<div class="hero">
<span class="eyebrow">Legal</span>
<h1>Oneyard Outfitters Partnership Terms</h1>
<p class="note">Version {{ $version }}</p>
@if (str_starts_with(strtolower($version), 'draft') || str_starts_with(strtolower($version), 'placeholder'))
<div class="draft"><strong>Draft.</strong> These terms have not been reviewed by a lawyer and are not final. Items in [square brackets] are undecided.</div>
@endif
</div>

<div class="body">
<h2>1. About Oneyard and how to contact us</h2>
<p>These terms govern the relationship between Oneyard Outfitters (“Oneyard”) and its partners. By registering, making a deposit or taking part in the partnership programme you agree to be bound by them.</p>
<p>Registered company name: Oneyard [confirm exact CAC-registered name].<br>Business address: 42 Etche Road, Aba, Abia State, Nigeria.<br>Telephone: 09032467533.<br>Email: contact@oneyardoutfitters.com.<br>All official communications and enquiries must go through these details.</p>

<h2>2. What this is</h2>
<p>The programme lets approved partners place funds (“principal”) with Oneyard. In return, partners share in a weekly pool described below. It is not a bank account, a savings product or a deposit with a licensed bank, and funds are not covered by any deposit insurance.</p>

<h2>3. Becoming a partner and identity verification</h2>
<p>You must be an active, approved partner account, give accurate information and use your own funds. To complete registration and verification you must provide your Bank Verification Number (BVN), National Identification Number (NIN) and a valid government-issued identification [confirm when and how these are collected]. Oneyard may request additional information where reasonably necessary for identity verification, fraud prevention or regulatory compliance, and may suspend or close an account or refuse a deposit. Personal information and identification documents are handled under Nigerian data protection law and Oneyard’s Privacy Policy.</p>

<h2>4. Deposits</h2>
<p>The minimum deposit is ₦{{ number_format((float) config('arbitrage.deposit_minimum', 10000)) }}. Deposits are made through the payment channels approved by Oneyard: Paystack (card or bank), or bank transfer or cash recorded with proof. A Paystack deposit is confirmed automatically once Paystack verifies it. Other deposits count only after finance confirms them. Oneyard may refuse or refund a deposit it cannot verify.</p>
<p>Applicable Paystack transaction and processing fees are accounted for in the deposit reconciliation and are deducted from the deposit after it has been confirmed [confirm how fees are applied to the principal credited]. You will be given a record of the confirmed deposit and any deductions.</p>

<h2>5. When principal starts counting</h2>
<p>A confirmed deposit counts as principal from the first weekly cycle that starts after the Lagos-time date it was confirmed. It does not count in a cycle already running.</p>

<h2>6. The weekly cycle and the pool</h2>
<p>A cycle is six business days. A business day is a Lagos date on which at least one Oneyard store opened and closed its daily cash record. When a cycle is complete, Oneyard adds up the net profit of all its stores for those days. Store losses reduce the total. The pool is 15% of that total after deducting any business debts that are overdue and unpaid, and it is never more than a yearly ceiling of 30% of the principal in the cycle (pro-rated by the calendar days the cycle covers). If the share would exceed the ceiling, the difference stays with Oneyard and is not carried forward. If the total is zero or negative, the pool is zero and nothing is paid for that cycle. Losses and profit are not carried over.</p>
<p>The pool is divided among partners in proportion to their principal at the start of the cycle. Amounts are rounded down to the cent, and any remainder stays with Oneyard. Oneyard keeps the rest of the profit.</p>

<h2>7. Calculations and queries</h2>
<p>Calculations generated by Oneyard’s system from recorded sales, collections and operating expenses are the official basis for balances, contributions, returns and other figures. You must review your records regularly. Any error, discrepancy or objection must be reported through Oneyard’s official channels within three (3) calendar days of the transaction or calculation being made available. Oneyard will review and investigate properly submitted queries. This does not exclude the correction of fraud, proven system errors or other matters that cannot lawfully be excluded.</p>

<h2>8. Protection of principal and no guaranteed returns</h2>
<p>Earnings are not guaranteed and may be zero. Past cycles do not predict future ones. The 30% ceiling is a limit, not a target or a promise of any return. [Statement of the protection or safeguards, if any, applying to principal, and how partners rank if Oneyard cannot pay: to be inserted.] Any statement that a deposit or principal is protected, guaranteed or covered by the Securities and Exchange Commission (SEC) applies only to the extent of the actual approval, authorization or protection arrangement governing the product. You will be given relevant information about the nature and extent of any protection before committing funds.</p>

<h2>9. Your wallet, withdrawals and reinvestment</h2>
<p>Pool earnings are credited to your Oneyard wallet. You may withdraw earnings using the wallet withdrawal process, which uses an email one-time code, a registered payout account (usable 24 hours after it is added or changed) and a limit of one request per day, subject to the minimum amount. You may reinvest wallet earnings (minimum ₦{{ number_format((float) config('arbitrage.reinvest_minimum', 1000)) }}). Reinvested amounts become principal from the next cycle and cannot be cancelled.</p>
<p>To withdraw principal you must submit a formal request at least {{ (int) config('arbitrage.principal_notice_days', 30) }} days in advance. The notice period starts from [the date of the request / the date Oneyard acknowledges the request: confirm]. The principal is released to your wallet on or after the end of the notice period and keeps counting in cycles until it is released. Requests are processed under these terms, the verification requirements and the withdrawal procedures.</p>

<h2>10. Official channels and payments</h2>
<p>Complaints, queries, withdrawal requests and other notices must go through Oneyard’s official channels. Do not treat unofficial telephone numbers, personal accounts or third-party statements as authority to make payments or change arrangements. Oneyard is not responsible for payments made to unauthorized accounts.</p>

<h2>11. Risk acknowledgement</h2>
<p>Taking part may involve financial risk. You may experience a reduction in the value of your principal or lose some or all of the funds you contributed. Risks include store losses, theft, stock damage or write-offs, customer non-payment, system or data errors, regulatory change and business failure. Only deposit money you can afford to lose. Oneyard will disclose material risks before you take part. [Confirm the final risk allocation with the lawyer.]</p>

<h2>12. Anti-money laundering and source of funds</h2>
<p>You declare that funds you deposit come from lawful sources. Oneyard may request information or documents to verify the source of funds. You must not use the service for money laundering, terrorist financing, fraud or any other unlawful activity. Oneyard may restrict, suspend or report suspicious transactions where the law requires, and you must cooperate with reasonable verification requests.</p>

<h2>13. Suspension and termination</h2>
<p>Oneyard may suspend or terminate an account for suspected fraud, false documentation, unlawful activity, breach of these terms or a regulatory requirement. While an account is suspended, Oneyard may restrict withdrawals or transactions to the extent reasonably necessary and legally permitted. Any remaining verified balance is reconciled and handled under applicable law and these terms. Closing an account does not extinguish a legitimate amount owed to you. Oneyard will give the reason where legally permitted.</p>

<h2>14. Changes to these terms</h2>
<p>Oneyard may amend these terms to reflect operational, commercial or regulatory changes. You will receive at least three (3) days’ prior notice before a material amendment takes effect, except where the law or a regulator requires an immediate change. If you disagree with a material amendment you may notify Oneyard and request withdrawal or termination under the withdrawal provisions. Each new version must be accepted before you can deposit, reinvest or request a principal withdrawal again. Continued participation after the effective date is acceptance where legally permissible. No amendment retrospectively removes an accrued contractual right or imposes an undisclosed obligation.</p>

<h2>15. Death or incapacity</h2>
<p>If a partner dies, Oneyard requires appropriate documents before recognizing a personal representative, executor or other legally authorized claimant, and any verified balance is handled under Nigerian succession and estate laws. If a partner becomes legally incapacitated, Oneyard may require evidence of a duly appointed representative before processing instructions or payments, and may restrict account activity while it verifies the documents.</p>

<h2>16. Unclaimed funds</h2>
<p>If you cannot be contacted or funds remain unclaimed, Oneyard will make reasonable efforts to reach you through your last known official contact details. Unclaimed balances stay subject to these terms and Nigerian law and are not treated as forfeited only because you were unreachable. Any transfer, retention or treatment of unclaimed funds will comply with legal and regulatory requirements.</p>

<h2>17. Tax</h2>
<p>You are responsible for personal taxes arising from your participation, income or returns under Nigerian tax laws, and for giving accurate tax information. Oneyard may deduct or remit withholding tax or other statutory deductions where the law requires, and will provide transaction or tax documents where the law requires.</p>

<h2>18. Limitation of liability and force majeure</h2>
<p>Oneyard will exercise reasonable care in managing its responsibilities and is not liable for losses arising directly from circumstances beyond its reasonable control, except where liability cannot lawfully be excluded. Nothing in these terms excludes liability for fraud, wilful misconduct or liability that cannot legally be limited, or removes an express obligation concerning your funds.</p>
<p>Neither party is responsible for a failure or delay caused by circumstances reasonably beyond its control, such as natural disasters, civil unrest, government restrictions, major infrastructure failures or widespread network disruption. The affected party must notify the other as soon as reasonably practicable and take reasonable steps to limit the effects. If the disruption continues for an extended period, the parties will discuss arrangements for outstanding obligations and funds.</p>

<h2>19. Personal data</h2>
<p>Oneyard collects and uses your name, contact, payment and account data to run the programme and meet legal duties, in line with Nigerian data protection law and Oneyard’s Privacy Policy.</p>

<h2>20. Law and disputes</h2>
<p>These terms are governed by the laws of the Federal Republic of Nigeria. Disputes are handled in stages: (1) the parties first try to resolve the matter amicably by direct communication and good-faith negotiation; (2) if that fails, the dispute goes to mediation before a mutually agreed independent mediator; (3) if mediation does not resolve it, the matter may go to arbitration under applicable Nigerian arbitration law or to a court of competent jurisdiction, as agreed by the parties. Arbitration seat: [insert agreed city, Nigeria]. Language: English. Costs: [confirm which party bears the reasonable costs of the dispute resolution process], subject to applicable law and any contrary order of the tribunal or court.</p>

<h2>21. Acceptance and contact</h2>
<p>By registering, depositing funds or taking part, you confirm that you have read, understood and accepted these terms. Oneyard may review and update them, subject to applicable law and the notice in section 14.</p>
<p>Oneyard, 42 Etche Road, Aba, Abia State, Nigeria. Telephone: 09032467533. Email: contact@oneyardoutfitters.com.</p>
</div>
</article></main>
</body>
</html>