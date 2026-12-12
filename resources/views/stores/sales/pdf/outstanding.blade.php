<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Outstanding sales — {{ $store->name }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
    h1 { font-size: 16px; margin: 0 0 2px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th { background: #f1f5f9; text-align: left; font-size: 9px; text-transform: uppercase; padding: 5px 4px; border-bottom: 1px solid #cbd5e1; }
    td { padding: 5px 4px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .r { text-align: right; }
    tfoot td { font-weight: bold; border-top: 2px solid #0f172a; border-bottom: 0; }
</style>
</head>
<body>
@include('pdf.partials.letterhead')
    <h1>Outstanding sales</h1>
    <div class="muted">{{ $store->name }} &middot; Generated {{ $generatedAt }} (Lagos time)
        @if ($filterLabel) &middot; {{ $filterLabel }} @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Customer</th><th>Phone</th><th>Sale</th><th>Date</th>
                <th class="r">Total</th><th class="r">Paid</th><th class="r">Returns</th><th class="r">Balance</th><th class="r">Age (days)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row['customer'] }}</td>
                    <td>{{ $row['phone'] }}</td>
                    <td>{{ $row['sale_number'] }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td class="r">{{ number_format((float) $row['total'], 2) }}</td>
                    <td class="r">{{ number_format((float) $row['paid'], 2) }}</td>
                    <td class="r">{{ number_format((float) $row['returns'], 2) }}</td>
                    <td class="r">{{ number_format((float) $row['balance'], 2) }}</td>
                    <td class="r">{{ $row['age_days'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:16px">No outstanding sales.</td></tr>
            @endforelse
        </tbody>
        @if ($report['count'] > 0)
            <tfoot>
                <tr>
                    <td colspan="4">{{ $report['count'] }} {{ $report['count'] === 1 ? 'sale' : 'sales' }}</td>
                    <td class="r">{{ number_format((float) $report['totals']['total'], 2) }}</td>
                    <td class="r">{{ number_format((float) $report['totals']['paid'], 2) }}</td>
                    <td class="r">{{ number_format((float) $report['totals']['returns'], 2) }}</td>
                    <td class="r">{{ number_format((float) $report['totals']['balance'], 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
