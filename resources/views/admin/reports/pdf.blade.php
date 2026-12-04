<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #2E2C3A; font-size: 12px; margin: 24px; }
        h1 { font-size: 20px; margin: 0; color: #577021; }
        h2 { font-size: 15px; margin: 22px 0 8px; }
        .muted { color: #6B6979; }
        .summary { margin: 14px 0; }
        .summary span { display: inline-block; background: #FFF4D6; border-radius: 8px; padding: 8px 12px; margin: 0 8px 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #FFE9E1; text-align: left; padding: 7px; font-size: 11px; }
        td { border-bottom: 1px solid #EDF9D3; padding: 7px; }
        .footer { margin-top: 24px; font-size: 10px; color: #6B6979; }
        @media print { .no-print { display: none; } body { margin: 10mm; } }
    </style>
</head>
<body>
    @if ($print)
        <p class="no-print" style="background:#FFF1D6;padding:10px;border-radius:8px">Use your browser's <b>Print → Save as PDF</b>. (Install <code>barryvdh/laravel-dompdf</code> to download PDFs directly.)</p>
    @endif

    <h1>Peko Paw – {{ $report['title'] }}</h1>
    <div class="muted">{{ $report['from']->format('j M Y') }} – {{ $report['to']->format('j M Y') }} · {{ \App\Services\ReportService::PERIODS[$report['period']] }} summary · generated {{ now()->format('j M Y, g:i A') }}</div>

    <div class="summary">
        @foreach ($report['summary'] as $label => $value)<span><b>{{ $label }}:</b> {{ $value }}</span>@endforeach
    </div>

    <h2>{{ \App\Services\ReportService::PERIODS[$report['period']] }} summary</h2>
    <table>
        <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($report['rows'] as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
    </table>

    <h2>{{ $report['extraTitle'] }}</h2>
    <table>
        <thead><tr>@foreach ($report['extraColumns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($report['extraRows'] as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
    </table>

    <div class="footer">Peko Paw Pet Paradise · Admin report</div>

    @if ($print)<script>window.addEventListener('load', function () { window.print(); });</script>@endif
</body>
</html>
