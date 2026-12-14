<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your reward - Oneyard Outfitters</title>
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
                        <h1 style="margin:0;color:#0f172a;font-size:25px;line-height:1.3;font-weight:700;">Thank you for your purchase</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 32px 36px 32px;">
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">Hello {{ $name }},</p>
                        <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                            As a thank-you, you have a free <strong>&#8358;{{ $amount }}</strong> airtime reward. Choose your network using the button below and it will be sent to the phone number we have on record for you.
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td align="left">
                                    <a href="{{ $claimUrl }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">
                                        Claim your reward
                                    </a>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:26px 0 14px;font-size:13px;line-height:1.6;color:#64748b;">
                            This link works once and expires on {{ $expiresAt->format('j F Y') }}. Please do not forward it.
                        </p>
                        <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#64748b;">
                            Your receipt: <a href="{{ $receiptUrl }}" style="color:#0f172a;">view receipt</a>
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
