<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to the Oneyard arbitrage partnership</title>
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
                            <div style="display:inline-block;margin-bottom:14px;padding:7px 12px;background-color:#eef2ff;color:#4338ca;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;">Arbitrage partnership</div>
                            <h1 style="margin:0 0 20px 0;font-size:27px;line-height:1.3;color:#0f172a;font-weight:700;">Welcome to the Oneyard arbitrage partnership</h1>
                            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Hello {{ $partner->name }},</p>
                            <p style="margin:0 0 18px 0;font-size:15px;line-height:1.7;color:#334155;">Thank you for your interest. We have created your arbitrage partner account for <strong style="color:#0f172a;">{{ $partner->email }}</strong>. Set your password to activate it. This one-use link expires in {{ $expiresHours }} hours.</p>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px 0;">
                                <tr>
                                    <td align="center" bgcolor="#0f172a" style="border-radius:8px;">
                                        <a href="{{ $setupUrl }}" style="display:inline-block;padding:14px 24px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;line-height:1.3;border-radius:8px;border:1px solid #0f172a;">Set Up My Account</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 24px 0;font-size:12px;line-height:1.7;color:#64748b;word-break:break-all;">If the button does not work, copy this link into your browser:<br>{{ $setupUrl }}</p>

                            @if (count($roleNames) > 0 || count($access) > 0)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;">
                                    <tr>
                                        <td style="padding:18px 20px;">
                                            <span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Your access</span>
                                            @if (count($roleNames) > 0)
                                                <p style="margin:8px 0 0 0;font-size:15px;line-height:1.6;color:#0f172a;"><strong>{{ implode(', ', $roleNames) }}</strong></p>
                                            @endif
                                            @if (count($access) > 0)
                                                <p style="margin:10px 0 6px 0;font-size:14px;line-height:1.6;color:#334155;">With this account you can use:</p>
                                                <ul style="margin:0;padding-left:20px;font-size:14px;line-height:1.7;color:#334155;">
                                                    @foreach ($access as $line)
                                                        <li>{{ $line }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <p style="margin:0 0 8px 0;font-size:15px;line-height:1.7;color:#0f172a;font-weight:700;">What to do next</p>
                            <ol style="margin:0 0 24px 0;padding-left:20px;font-size:14px;line-height:1.8;color:#334155;">
                                <li>Set your password and sign in.</li>
                                <li>Read and accept the current partnership terms.</li>
                                <li>Complete identity verification (BVN, NIN, a government ID and a selfie).</li>
                                <li>Then you can make your first deposit.</li>
                            </ol>

                            <p style="margin:0;font-size:13px;line-height:1.7;color:#64748b;">If you did not ask to join, you can ignore this email. The link stops working by itself.</p>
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
