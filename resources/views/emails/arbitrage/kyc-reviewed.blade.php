<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identity verification — Oneyard Outfitters</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;padding:32px 16px;background-color:#f1f5f9;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr><td style="padding:28px 32px;border-bottom:1px solid #e2e8f0;">
                    <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters" width="180" style="display:block;width:180px;max-width:100%;height:auto;border:0;">
                </td></tr>
                <tr><td style="padding:32px;">
                    @if ($approved)
                    <h1 style="margin:0 0 20px 0;font-size:24px;line-height:1.3;color:#0f172a;font-weight:700;">Your identity was verified</h1>
                    <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Hello {{ $name }}, your identity details were approved. You can now make deposits.</p>
                    @else
                    <h1 style="margin:0 0 20px 0;font-size:24px;line-height:1.3;color:#0f172a;font-weight:700;">Your identity details were not approved</h1>
                    <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Hello {{ $name }}, we could not approve your details.</p>
                    <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;"><strong>Reason:</strong> {{ $reason }}</p>
                    <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Please correct this and submit again.</p>
                    @endif

                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:8px;"><tr>
                        <td align="center" bgcolor="#0f172a" style="border-radius:8px;">
                            <a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">{{ $button }}</a>
                        </td>
                    </tr></table>
                </td></tr>
                <tr><td style="padding:22px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                    <p style="margin:0;font-size:12px;line-height:1.7;color:#64748b;">
                        This is an automated account notification. Please do not reply directly to this email.<br>
                        <strong style="color:#0f172a;">Oneyard Outfitters</strong>
                    </p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
