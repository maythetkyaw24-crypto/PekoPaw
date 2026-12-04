<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Flowchart 5 – View Reports (see ReportService for the steps). */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $params = $this->params($request);
        $report = $this->reports->build(...$params);

        return view('admin.reports.index', [
            'report' => $report,
            'overview' => $this->reports->overview($params[1], $params[2]),
            'chart' => $this->chart($report),
            'types' => ReportService::TYPES,
            'periods' => ReportService::PERIODS,
            'input' => ['type' => $params[0], 'from' => $params[1]->toDateString(), 'to' => $params[2]->toDateString(), 'period' => $params[3]],
        ]);
    }

    /** SVG geometry for the trend chart (smooth line + filled area, nice y-axis ticks, spaced x labels). */
    private function chart(array $report): ?array
    {
        $data = $report['chart'];
        if (! count($data)) {
            return null;
        }

        [$w, $h, $left, $right, $top, $bottom] = [760, 260, 52, 14, 14, 30];
        $max = max(1, max($data));
        $step = $this->niceStep($max / 4);
        $yMax = $step * ceil($max / $step);
        $n = count($data);
        $innerW = $w - $left - $right;
        $innerH = $h - $top - $bottom;

        $points = [];
        $i = 0;
        foreach ($data as $key => $value) {
            $x = $n === 1 ? $left + $innerW / 2 : $left + $innerW * $i / ($n - 1);
            $y = $top + $innerH * (1 - $value / $yMax);
            $label = match ($report['period']) {
                'daily' => Carbon::parse($key)->format('M j'),
                'monthly' => Carbon::parse($key.'-01')->format('M Y'),
                default => (string) $key,
            };
            $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $label, 'value' => $value];
            $i++;
        }

        // Catmull-Rom → cubic Bézier for a smooth line.
        $line = 'M'.$points[0]['x'].','.$points[0]['y'];
        for ($k = 0; $k < $n - 1; $k++) {
            $p0 = $points[max(0, $k - 1)];
            $p1 = $points[$k];
            $p2 = $points[$k + 1];
            $p3 = $points[min($n - 1, $k + 2)];
            $c1x = $p1['x'] + ($p2['x'] - $p0['x']) / 6;
            $c1y = min($top + $innerH, $p1['y'] + ($p2['y'] - $p0['y']) / 6);
            $c2x = $p2['x'] - ($p3['x'] - $p1['x']) / 6;
            $c2y = min($top + $innerH, $p2['y'] - ($p3['y'] - $p1['y']) / 6);
            $line .= sprintf(' C%.1f,%.1f %.1f,%.1f %.1f,%.1f', $c1x, $c1y, $c2x, $c2y, $p2['x'], $p2['y']);
        }
        if ($n === 1) {
            $line = 'M'.$left.','.$points[0]['y'].' L'.($w - $right).','.$points[0]['y'];
        }
        $baseY = $top + $innerH;
        $firstX = $n === 1 ? $left : $points[0]['x'];
        $lastX = $n === 1 ? $w - $right : $points[$n - 1]['x'];
        $area = $line.' L'.$lastX.','.$baseY.' L'.$firstX.','.$baseY.' Z';

        $ticks = [];
        for ($v = 0; $v <= $yMax + 0.0001; $v += $step) {
            $ticks[] = ['y' => round($top + $innerH * (1 - $v / $yMax), 1), 'label' => $this->short($v)];
        }

        $every = max(1, (int) ceil($n / 7));
        foreach ($points as $k => &$p) {
            $p['showLabel'] = $k % $every === 0 || $k === $n - 1;
        }
        unset($p);

        return compact('w', 'h', 'left', 'right', 'top', 'bottom', 'baseY', 'line', 'area', 'points', 'ticks');
    }

    private function niceStep(float $raw): float
    {
        $raw = max($raw, 1);
        $mag = 10 ** floor(log10($raw));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($raw <= $m * $mag) {
                return $m * $mag;
            }
        }

        return 10 * $mag;
    }

    private function short(float $v): string
    {
        return match (true) {
            $v >= 1_000_000 => rtrim(rtrim(number_format($v / 1_000_000, 1), '0'), '.').'M',
            $v >= 1_000 => rtrim(rtrim(number_format($v / 1_000, 1), '0'), '.').'K',
            default => (string) round($v),
        };
    }

    /** Export Report? Yes → Export as PDF or Excel. */
    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);

        $report = $this->reports->build(...$this->params($request));
        $file = 'peko-paw-'.$report['type'].'-report-'.$report['from']->format('Ymd').'-'.$report['to']->format('Ymd');

        if (! $report['hasData']) {
            return back()->with('error', 'No data to export for this date range.');
        }

        if ($format === 'excel') {
            return $this->csv($report, $file.'.csv');
        }

        // PDF: uses barryvdh/laravel-dompdf when installed, otherwise opens a print-ready page (Save as PDF).
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.pdf', ['report' => $report, 'print' => false])
                ->setPaper('a4', 'landscape')
                ->download($file.'.pdf');
        }

        return view('admin.reports.pdf', ['report' => $report, 'print' => true]);
    }

    private function params(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ReportService::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', Rule::in(array_keys(ReportService::PERIODS))],
        ]);

        return [
            $data['type'] ?? 'sales',
            isset($data['from']) ? Carbon::parse($data['from']) : today()->startOfMonth(),
            isset($data['to']) ? Carbon::parse($data['to']) : today(),
            $data['period'] ?? 'daily',
        ];
    }

    /** Excel-compatible CSV (UTF-8 with BOM so Excel shows Myanmar text correctly). */
    private function csv(array $report, string $filename)
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$report['title']]);
            fputcsv($out, ['From '.$report['from']->format('j M Y').' to '.$report['to']->format('j M Y'), 'Summary: '.ReportService::PERIODS[$report['period']]]);
            fputcsv($out, []);
            foreach ($report['summary'] as $k => $v) fputcsv($out, [$k, $v]);
            fputcsv($out, []);
            fputcsv($out, $report['columns']);
            foreach ($report['rows'] as $row) fputcsv($out, $row);
            fputcsv($out, []);
            fputcsv($out, [$report['extraTitle']]);
            fputcsv($out, $report['extraColumns']);
            foreach ($report['extraRows'] as $row) fputcsv($out, $row);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
