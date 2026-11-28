<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit offer — Oneyard Outfitters</title>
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
                        <h1 style="margin:0;color:#0f172a;font-size:25px;line-height:1.3;font-weight:700;">Your credit offer</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 32px 36px 32px;">
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">Hello {{ $offer->person_name }},</p>
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                            {{ $store->name }} has offered you the credit below. Please review the details and the terms, then confirm your information using the secure link.
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 22px;border:1px solid #e2e8f0;border-radius:8px;">
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;">Amount offered</td><td align="right" style="padding:10px 14px;font-size:14px;font-weight:700;color:#0f172a;">₦{{ number_format((float) $offer->amount, 2) }}</td></tr>
                            @if((float) $offer->commission_amount > 0)
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Commission ({{ rtrim(rtrim((string) $offer->commission_percent, '0'), '.') }}%)</td><td align="right" style="padding:10px 14px;font-size:14px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">₦{{ number_format((float) $offer->commission_amount, 2) }}</td></tr>
                            @endif
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Total to repay</td><td align="right" style="padding:10px 14px;font-size:14px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">₦{{ number_format((float) $offer->repayable_amount, 2) }}</td></tr>
                            <tr><td style="padding:10px 14px;font-size:14px;color:#64748b;border-top:1px solid #e2e8f0;">Repay by</td><td align="right" style="padding:10px 14px;font-size:14px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $offer->due_date->format('j F Y') }}</td></tr>
                        </table>
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                            You will be asked to read and accept the terms before you submit.
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td align="left">
                                    <a href="{{ $offerUrl }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">
                                        Review Offer
                                    </a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:26px 0 14px;font-size:13px;line-height:1.6;color:#64748b;">
                            This link is personal to you and expires on {{ $expiresAt->format('j F Y') }}. Please do not forward it.
                        </p>
                        <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                            If you were not expecting this message, you can ignore it or contact Oneyard Outfitters.
                        </p>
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
