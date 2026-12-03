<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Update — Oneyard Outfitters</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;padding:32px 16px;background-color:#f1f5f9;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px;border-bottom:1px solid #e2e8f0;">
                            <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters" width="180" style="display:block;width:180px;max-width:100%;height:auto;border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            @if ($confirmed)
<div style="display:inline-block;margin-bottom:14px;padding:7px 12px;background-color:#ecfdf5;color:#047857;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;">Confirmed</div>
@else
<div style="display:inline-block;margin-bottom:14px;padding:7px 12px;background-color:#fef2f2;color:#b91c1c;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;">Rejected</div>
@endif
                            <h1 style="margin:0 0 20px 0;font-size:27px;line-height:1.3;color:#0f172a;font-weight:700;">@if ($confirmed)
Your deposit was confirmed
@else
Your deposit was not accepted
@endif</h1>
                            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Hello {{ $partner->name }},</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;"><tr><td style="padding:18px 20px;"><span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Deposit amount</span><br><strong style="font-size:22px;color:#0f172a;line-height:1.8;">₦{{ number_format((float) $deposit->amount, 2) }}</strong></td></tr></table>
@if ($confirmed)
<p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">It counts as principal from the first cycle that starts after {{ optional($deposit->effective_after)->format('j M Y') ?? 'confirmation' }}.</p>
@else
<p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;"><strong>Reason:</strong> {{ $deposit->reject_reason }}</p>
                            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">You may declare a new deposit.</p>
@endif

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:8px;">
                                <tr>
                                    <td align="center" bgcolor="#0f172a" style="border-radius:8px;">
                                        <a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;line-height:1.3;border-radius:8px;border:1px solid #0f172a;">View My Arbitrage Account</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:12px;line-height:1.7;color:#64748b;">
                                This is an automated account notification. Please do not reply directly to this email.<br>
                                <strong style="color:#0f172a;">Oneyard Outfitters</strong><br>
                                Institutional Supply &amp; Uniform Management
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
