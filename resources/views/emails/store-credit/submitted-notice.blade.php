<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Store credit offer ready — Oneyard Outfitters</title>
    <style>
        @media only screen and (max-width: 480px) {
            .oy-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .oy-outer { padding: 16px 8px !important; }
            .oy-amount { font-size: 24px !important; }
            .oy-h1 { font-size: 22px !important; }
            .oy-btn-cell { display: block !important; width: 100% !important; }
            .oy-btn { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
{{-- Preview text shown in inbox lists --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#f1f5f9;">
    {{ $offer->person_name }} has accepted the terms for a store credit offer at {{ $store->name }}. It now needs approval.
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="oy-outer" style="width:100%;margin:0;padding:32px 16px;background-color:#f1f5f9;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">

                {{-- Logo --}}
                <tr>
                    <td class="oy-pad" style="padding:24px 32px;border-bottom:1px solid #e2e8f0;">
                        <img src="{{ asset('images/oneyard/oneyard_logo.png') }}" alt="Oneyard Outfitters" style="display:block;width:auto;height:52px;max-width:210px;border:0;color:#0f172a;font-size:16px;font-weight:700;">
                    </td>
                </tr>

                {{-- Hero --}}
                <tr>
                    <td class="oy-pad" bgcolor="#0f172a" style="padding:28px 32px;background-color:#0f172a;">
                        <p style="margin:0 0 10px;font-size:11px;line-height:1.4;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#fbbf24;">Needs approval</p>
                        <h1 class="oy-h1" style="margin:0;color:#ffffff;font-size:26px;line-height:1.3;font-weight:700;">Store credit offer ready for approval</h1>
                        <p style="margin:10px 0 0;font-size:13px;line-height:1.5;color:#cbd5e1;">{{ $store->name }}</p>
                    </td>
                </tr>

                {{-- Message --}}
                <tr>
                    <td class="oy-pad" style="padding:28px 32px 8px 32px;">
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#334155;">
                            {{ $offer->person_name }} has confirmed their details and accepted the terms for a store credit offer at <strong style="color:#0f172a;">{{ $store->name }}</strong>. It now needs approval.
                        </p>
                    </td>
                </tr>

                {{-- Amount highlight --}}
                <tr>
                    <td class="oy-pad" style="padding:20px 32px 8px 32px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #a7f3d0;border-radius:10px;background-color:#ecfdf5;">
                            <tr>
                                <td style="padding:16px 18px;">
                                    <p style="margin:0;font-size:11px;line-height:1.4;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#047857;">Store credit amount</p>
                                    <p class="oy-amount" style="margin:6px 0 0;font-size:28px;line-height:1.2;font-weight:700;color:#022c22;">₦{{ number_format((float) $offer->amount, 2) }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Details --}}
                <tr>
                    <td class="oy-pad" style="padding:12px 32px 0 32px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #e2e8f0;border-radius:10px;">
                            <tr>
                                <td style="padding:12px 14px;font-size:14px;color:#64748b;">Phone</td>
                                <td align="right" style="padding:12px 14px;font-size:14px;color:#0f172a;">{{ $offer->person_phone }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 14px;font-size:14px;color:#4338ca;font-weight:700;border-top:1px solid #e2e8f0;background-color:#eef2ff;">Total to pay</td>
                                <td align="right" style="padding:12px 14px;font-size:14px;font-weight:700;color:#1e1b4b;border-top:1px solid #e2e8f0;background-color:#eef2ff;">₦{{ number_format((float) $offer->repayable_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 14px;font-size:14px;color:#1d4ed8;font-weight:700;border-top:1px solid #e2e8f0;background-color:#eff6ff;">Pay by</td>
                                <td align="right" style="padding:12px 14px;font-size:14px;font-weight:700;color:#172554;border-top:1px solid #e2e8f0;background-color:#eff6ff;">{{ $offer->due_date->format('j F Y') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 14px;font-size:14px;color:#6d28d9;font-weight:700;border-top:1px solid #e2e8f0;background-color:#f5f3ff;">Terms accepted</td>
                                <td align="right" style="padding:12px 14px;font-size:14px;font-weight:700;color:#2e1065;border-top:1px solid #e2e8f0;background-color:#f5f3ff;">Version {{ $offer->consent_terms_version }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Button --}}
                <tr>
                    <td class="oy-pad" style="padding:22px 32px 32px 32px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                            <tr>
                                <td align="left" class="oy-btn-cell">
                                    <a href="{{ $creditUrl }}" class="oy-btn" style="display:inline-block;padding:14px 28px;background-color:#0f172a;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;border-radius:8px;">
                                        Open store credit
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td class="oy-pad" style="padding:22px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">Regards,<br><strong style="color:#0f172a;">Oneyard Outfitters</strong></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>