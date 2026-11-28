<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit offer ready — Oneyard Outfitters</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0;padding:32px 16px;background-color:#f1f5f9;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr>
                    <td style="padding:28px 32px;border-bottom:1px solid #e2e8f0;">
                        <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters" style="display:block;width:auto;height:52px;max-width:210px;border:0;">
                    </td>
                </tr>
                <tr>
                    <td style="padding:36px 32px 12px 32px;">
                        <h1 style="margin:0;color:#0f172a;font-size:22px;line-height:1.3;font-weight:700;">Credit offer ready for approval</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 32px 36px 32px;">
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                            {{ $offer->person_name }} has confirmed their details and accepted the terms for a credit offer at <strong>{{ $store->name }}</strong>. It now needs approval.
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 22px;border:1px solid #e2e8f0;border-radius:8px;">
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;">Phone</td><td align="right" style="padding:10px 14px;font-size:14px;color:#0f172a;">{{ $offer->person_phone }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Amount</td><td align="right" style="padding:10px 14px;font-size:14px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">₦{{ number_format((float) $offer->amount, 2) }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Total to repay</td><td align="right" style="padding:10px 14px;font-size:14px;color:#0f172a;border-top:1px solid #e2e8f0;">₦{{ number_format((float) $offer->repayable_amount, 2) }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Repay by</td><td align="right" style="padding:10px 14px;font-size:14px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $offer->due_date->format('j F Y') }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Paying into</td><td align="right" style="padding:10px 14px;font-size:14px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $bankName ?? 'Bank' }} ending {{ $offer->account_last_four }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Terms accepted</td><td align="right" style="padding:10px 14px;font-size:14px;color:#0f172a;border-top:1px solid #e2e8f0;">Version {{ $offer->consent_terms_version }}</td></tr>
                        </table>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td align="left">
                                    <a href="{{ $creditUrl }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">
                                        Open store credit
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:22px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">Regards,<br><strong style="color:#0f172a;">Oneyard Outfitters</strong></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
