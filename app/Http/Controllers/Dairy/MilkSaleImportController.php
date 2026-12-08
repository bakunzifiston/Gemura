<?php

namespace App\Http\Controllers\Dairy;

use App\Http\Controllers\Controller;
use App\Models\MilkSale;
use App\Services\Dairy\MilkSaleImportService;
use App\Services\Reports\ReportExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MilkSaleImportController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', MilkSale::class);

        return view('dairy.sale-import');
    }

    public function template(string $format, ReportExporter $exporter): StreamedResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        Gate::authorize('create', MilkSale::class);

        $header = MilkSaleImportService::COLUMNS;
        $example = ['#'.now()->subDay()->format('Y-m-d'), 'sold', '250788123456', '25.5', '450', '11475', 'Morning milk'];

        return $format === 'csv' ? $exporter->csv('gemura-milk-sales-import-template', $header, [$example]) : $exporter->xlsx('gemura-milk-sales-import-template', __('dairy.sale_import.sheet'), $header, [$example], array_fill(0, count($header), false));
    }

    public function preview(Request $request, MilkSaleImportService $import): View
    {
        Gate::authorize('create', MilkSale::class);
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv,txt,xlsx']]);

        return view('dairy.sale-import-preview', ['preview' => $import->preview($request->user(), $request->file('file'))]);
    }

    public function confirm(Request $request, MilkSaleImportService $import): View
    {
        Gate::authorize('create', MilkSale::class);
        $data = $request->validate(['token' => ['required', 'uuid']]);

        return view('dairy.sale-import-result', ['result' => $import->run($request->user(), $data['token'])]);
    }

    public function report(Request $request, string $token, MilkSaleImportService $import, ReportExporter $exporter): StreamedResponse
    {
        Gate::authorize('create', MilkSale::class);
        $rows = $import->report($request->user(), $token);
        abort_if($rows === null, 404);

        return $exporter->csv('gemura-sales-import-report', ['line', 'party', 'result', 'reason'], array_map(fn ($r) => [$r['line'], $r['name'], $r['ok'] ? 'imported' : 'skipped', $r['error'] ?? ''], $rows));
    }
}
