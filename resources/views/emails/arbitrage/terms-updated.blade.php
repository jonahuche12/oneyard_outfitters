<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Updated Terms — Oneyard Outfitters</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;padding:32px 16px;background-color:#f1f5f9;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr><td style="padding:28px 32px;border-bottom:1px solid #e2e8f0;">
                    <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters" width="180" style="display:block;width:180px;max-width:100%;height:auto;border:0;">
                </td></tr>
                <tr><td style="padding:32px;">
                    <h1 style="margin:0 0 20px 0;font-size:25px;line-height:1.3;color:#0f172a;font-weight:700;">Our partnership terms have changed</h1>
                    <p style="margin:0 0 16px 0;font-size:15px;line-height:1.7;">Hello {{ $partner->name }},</p>
                    <p style="margin:0 0 16px 0;font-size:15px;line-height:1.7;">We have updated the partnership terms (version {{ $version }}). The main changes are:</p>
                    <ul style="margin:0 0 16px 18px;padding:0;font-size:15px;line-height:1.7;">
                        <li>The weekly pool is {{ $rate }}% of store profit after overdue business debts.</li>
                        <li>Partner earnings are limited by a yearly ceiling of {{ $ceiling }}% of principal. This is a limit, not a promise of any return.</li>
                        <li>You may ask to withdraw principal by giving {{ $noticeDays }} days’ notice.</li>
                    </ul>
                    <p style="margin:0 0 16px 0;font-size:15px;line-height:1.7;">Returns are not guaranteed and can be nothing in a loss week. Please read the terms and accept them. Until you accept, you cannot declare a deposit, reinvest or request a principal withdrawal.</p>
                    <p style="margin:0 0 22px 0;font-size:13px;line-height:1.7;"><a href="{{ $termsUrl }}" style="color:#4338ca;">Read the full terms</a></p>
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                        <td align="center" bgcolor="#0f172a" style="border-radius:8px;">
                            <a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Review and Accept</a>
                        </td>
                    </tr></table>
                </td></tr>
                <tr><td style="padding:22px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                    <p style="margin:0;font-size:12px;line-height:1.7;color:#64748b;">This is an automated account notification. Please do not reply directly to this email.<br><strong style="color:#0f172a;">Oneyard Outfitters</strong></p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
