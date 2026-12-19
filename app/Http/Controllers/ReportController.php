<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $service): View
    {
        $range = $service->resolveDateRange(
            $request->string('preset')->toString(),
            $request->string('start_date')->toString(),
            $request->string('end_date')->toString()
        );

        $isOwner = Auth::user()->role === 'owner';
        $cards = $service->getHubSummaries($range['start'], $range['end'], $isOwner);

        return view('reports.index', [
            'cards' => $cards,
            'range' => $range,
        ]);
    }

    public function show(Request $request, string $slug, ReportService $service): View
    {
        if (! in_array($slug, ReportService::ALL_SLUGS, true)) {
            abort(404);
        }

        if (Auth::user()->role !== 'owner' && in_array($slug, ReportService::OWNER_ONLY_SLUGS, true)) {
            abort(403, 'Laporan finansial & payroll hanya dapat diakses oleh Owner.');
        }

        $range = $service->resolveDateRange(
            $request->string('preset')->toString(),
            $request->string('start_date')->toString(),
            $request->string('end_date')->toString()
        );

        $detail = $service->getDetail($slug, $range['start'], $range['end']);

        return view('reports.show', [
            'slug' => $slug,
            'detail' => $detail,
            'range' => $range,
        ]);
    }

    public function export(Request $request, string $slug, ReportService $service): StreamedResponse
    {
        if (! in_array($slug, ReportService::ALL_SLUGS, true)) {
            abort(404);
        }

        if (Auth::user()->role !== 'owner' && in_array($slug, ReportService::OWNER_ONLY_SLUGS, true)) {
            abort(403, 'Ekspor laporan ini hanya dapat diakses oleh Owner.');
        }

        $range = $service->resolveDateRange(
            $request->string('preset')->toString(),
            $request->string('start_date')->toString(),
            $request->string('end_date')->toString()
        );

        $detail = $service->getDetail($slug, $range['start'], $range['end']);
        $filename = "laporan-{$slug}-{$range['start_str']}-sd-{$range['end_str']}.csv";

        return response()->streamDownload(function () use ($detail) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $detail['columns']);
            foreach ($detail['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
