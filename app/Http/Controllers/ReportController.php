<?php

namespace App\Http\Controllers;

use App\Models\Ward;
use App\Support\Audit;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function show(Request $request)
    {
        return view('reports.show', $this->report($request));
    }

    public function export(Request $request)
    {
        $report = $this->report($request);
        Audit::record($request->user(), 'report.exported', 'report', details: ['from' => $report['from'], 'to' => $report['to']]);

        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['schema_version', 'from', 'to', 'ward_code', 'admissions', 'discharges', 'active_beds_now', 'occupied_beds_now'], escape: '');
            foreach ($report['wards'] as $ward) {
                fputcsv($output, [
                    1, $report['from'], $report['to'], $ward->code, $ward->admissions, $ward->discharges,
                    $ward->active_beds, $ward->occupied_beds,
                ], escape: '');
            }
            fclose($output);
        }, 'his-wards-'.$report['from'].'-'.$report['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function report(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $today = now(Format::TIMEZONE);
        $from = $data['from'] ?? $today->copy()->subDays(6)->toDateString();
        $to = $data['to'] ?? $today->toDateString();
        if ($to < $from) {
            throw ValidationException::withMessages(['to' => 'تاریخ پایان باید برابر یا پس از تاریخ شروع باشد.']);
        }
        $start = Carbon::parse($from, Format::TIMEZONE)->startOfDay()->utc();
        $end = Carbon::parse($to, Format::TIMEZONE)->endOfDay()->utc();

        $wards = Ward::query()->withCount([
            'encounters as admissions' => fn ($q) => $q->whereBetween('admitted_at', [$start, $end]),
            'encounters as discharges' => fn ($q) => $q->whereBetween('discharged_at', [$start, $end]),
            'beds as active_beds' => fn ($q) => $q->where('active', true),
            'beds as occupied_beds' => fn ($q) => $q->where('active', true)->whereHas('currentEncounter'),
        ])->orderBy('name')->get();

        return compact('from', 'to', 'wards');
    }
}
