<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Partnership Terms — Oneyard Outfitters</title>
<style>
body{margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;line-height:1.7}
main{max-width:760px;margin:0 auto;padding:32px 16px}
article{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px}
h1{font-size:26px;color:#0f172a;margin:0 0 6px}h2{font-size:17px;color:#0f172a;margin:26px 0 6px}
.draft{background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:8px;padding:12px 14px;font-size:14px;margin:16px 0}
.note{color:#64748b;font-size:13px}
</style>
</head>
<body>
<main><article>
@php $version = (string) config('arbitrage.terms_version'); @endphp
<h1>Oneyard Outfitters Partnership Terms</h1>
<p class="note">Version {{ $version }}</p>
@if (str_starts_with(strtolower($version), 'draft') || str_starts_with(strtolower($version), 'placeholder'))
<div class="draft"><strong>Draft.</strong> These terms have not been reviewed by a lawyer and are not final. Items in [square brackets] are undecided.</div>
@endif

<h2>1. What this is</h2>
<p>The Oneyard Outfitters partnership programme lets approved partners place funds (“principal”) with Oneyard Outfitters (“Oneyard”). In return, partners share in a weekly pool described below. It is not a bank account, a savings product or a deposit with a licensed bank, and funds are not covered by any deposit insurance.</p>

<h2>2. Becoming and staying a partner</h2>
<p>You must be an active, approved partner account. Oneyard may suspend or close a partner account, refuse a deposit, or ask for identity information at any time [lawyer to confirm identity-verification requirements]. You must give accurate information and use your own funds.</p>

<h2>3. Deposits</h2>
<p>The minimum deposit is ₦{{ number_format((float) config('arbitrage.deposit_minimum', 10000)) }}. You may deposit by Paystack (card or bank), or by bank transfer or cash recorded with proof. A Paystack deposit is confirmed automatically once Paystack verifies it. Other deposits count only after finance confirms them. Payment-processing fees [are absorbed by Oneyard / are deducted from the deposit: to be decided]. Oneyard may refuse or refund a deposit it cannot verify.</p>

<h2>4. When principal starts counting</h2>
<p>A confirmed deposit counts as principal from the first weekly cycle that starts after the Lagos-time date it was confirmed. It does not count in a cycle already running.</p>

<h2>5. The weekly cycle and the pool</h2>
<p>A cycle is six business days. A business day is a Lagos date on which at least one Oneyard store opened and closed its daily cash record. When a cycle is complete, Oneyard adds up the net profit of all its stores for those days. Store losses reduce the total. If the total is above zero, the pool is 5% of it. If the total is zero or negative, the pool is zero and nothing is paid for that cycle. Losses are not carried forward and profit is not carried over.</p>
<p>The pool is divided among partners in proportion to their principal at the start of the cycle. Amounts are rounded down to the cent, and any remainder stays with Oneyard. Oneyard keeps the rest of the profit. Net profit is calculated by Oneyard’s system from recorded sales, collections and operating expenses, and Oneyard’s calculation is final [lawyer to confirm audit or dispute rights].</p>

<h2>6. No guaranteed returns</h2>
<p>Earnings are not guaranteed and may be zero. Past cycles do not predict future ones. [Treatment of principal if the business makes losses or fails: to be stated by a lawyer. Do not promise principal protection unless legally and financially supportable.]</p>

<h2>7. Your wallet, withdrawals and reinvestment</h2>
<p>Pool earnings are credited to your Oneyard wallet. You may withdraw earnings using the wallet withdrawal process, which uses an email one-time code, a registered payout account (usable 24 hours after it is added or changed) and a limit of one request per day, subject to the minimum amount. You may reinvest wallet earnings (minimum ₦{{ number_format((float) config('arbitrage.reinvest_minimum', 1000)) }}). Reinvested amounts become principal from the next cycle and cannot be cancelled. [Withdrawal of principal: not yet available; the process and notice period are to be decided.]</p>

<h2>8. Risks</h2>
<p>You can lose some or all of your money. Risks include store losses, theft, stock damage or write-offs, customer non-payment, system or data errors, regulatory change and business failure. Only deposit money you can afford to lose.</p>

<h2>9. Records and notices</h2>
<p>Your deposits, principal, pool shares and wallet entries are recorded and shown in your partner page. Oneyard sends notices by email. You must keep your email address current.</p>

<h2>10. Suspension, closure and changes</h2>
<p>Oneyard may suspend or close an account for breach, suspected fraud or legal reasons, and will deal with remaining principal and earnings as the law and these terms allow. Oneyard may change these terms. Each new version must be accepted before you can deposit or reinvest again.</p>

<h2>11. Personal data</h2>
<p>Oneyard collects and uses your name, contact, payment and account data to run the programme and meet legal duties, in line with Nigerian data-protection law [lawyer to confirm privacy notice].</p>

<h2>12. Law and disputes</h2>
<p>These terms are governed by the laws of the Federal Republic of Nigeria. [Dispute-resolution forum: to be decided.]</p>

<h2>13. Contact</h2>
<p>For questions, contact an Oneyard Outfitters administrator [add official contact].</p>
</article></main>
</body>
</html>
