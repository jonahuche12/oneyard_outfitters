@php($logo = \App\Support\PdfBranding::logoDataUri())
<table style="width:100%; border-collapse:collapse; margin:0 0 12px;">
    <tr>
        @if ($logo)
            <td style="width:130px; padding:0 0 9px; border:0; vertical-align:middle;">
                <img src="{{ $logo }}" alt="Oneyard Outfitters" style="width:120px; max-width:120px; height:auto;">
            </td>
        @endif
        <td style="padding:0 0 9px; border:0; vertical-align:middle; text-align:{{ $logo ? 'right' : 'left' }};">
            <div style="font-size:14px; font-weight:bold; letter-spacing:0.3px; color:#0f172a;">Oneyard Outfitters</div>
            <div style="margin-top:2px; font-size:8px; font-weight:bold; letter-spacing:0.8px; text-transform:uppercase; color:#475569;">Institutional supply &amp; uniform management</div>
        </td>
    </tr>
    <tr>
        <td colspan="{{ $logo ? 2 : 1 }}" style="padding:0; border:0;">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="width:64px; height:3px; padding:0; border:0; background:#4f46e5; font-size:0; line-height:0;">&nbsp;</td>
                    <td style="height:3px; padding:0; border:0; background:#0f172a; font-size:0; line-height:0;">&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>
</table>