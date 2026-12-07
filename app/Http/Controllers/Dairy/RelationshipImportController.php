<?php

namespace App\Http\Controllers\Dairy;

use App\Http\Controllers\Controller;
use App\Models\SupplierCustomer;
use App\Services\Dairy\RelationshipImportService;
use App\Services\Reports\ReportExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelationshipImportController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', SupplierCustomer::class);

        return view('dairy.import', ['kinds' => $this->allowedKinds()]);
    }

    public function template(string $kind, string $format, ReportExporter $exporter): StreamedResponse
    {
        abort_unless(in_array($kind, ['supplier', 'customer'], true) && in_array($format, ['csv', 'xlsx'], true), 404);
        Gate::authorize('register', [SupplierCustomer::class, $kind]);

        $header = RelationshipImportService::COLUMNS[$kind];
        $example = $kind === 'supplier'
            ? ['# Example (this line is ignored)', 'Uwase', '250788123456', 'marie@example.com', '1199080012345678', 'Gatsibo', '450', 'yes', 'Bank of Kigali', '0123456789012']
            : ['# Example (this line is ignored)', 'Mugabo', '250788555111', 'jean@example.com', 'customer', '600', '', 'Kigali'];
        $name = "gemura-{$kind}s-import-template";

        return $format === 'csv' ? $exporter->csv($name, $header, [$example]) : $exporter->xlsx($name, __('dairy.import.sheet_'.$kind), $header, [$example], array_fill(0, count($header), false));
    }

    public function preview(Request $request, RelationshipImportService $import): View
    {
        Gate::authorize('create', SupplierCustomer::class);
        $data = $request->validate(['kind' => ['required', 'in:supplier,customer'], 'file' => ['required', 'file', 'max:2048', 'extensions:csv,txt,xlsx']]);
        Gate::authorize('register', [SupplierCustomer::class, $data['kind']]);

        return view('dairy.import-preview', ['preview' => $import->preview($request->user(), $data['kind'], $request->file('file'))]);
    }

    public function confirm(Request $request, RelationshipImportService $import): View
    {
        Gate::authorize('create', SupplierCustomer::class);
        $data = $request->validate(['token' => ['required', 'uuid']]);

        return view('dairy.import-result', ['result' => $import->run($request->user(), $data['token'])]);
    }

    public function report(Request $request, string $token, RelationshipImportService $import, ReportExporter $exporter): StreamedResponse
    {
        Gate::authorize('create', SupplierCustomer::class);
        $rows = $import->report($request->user(), $token);
        abort_if($rows === null, 404);

        return $exporter->csv('gemura-import-report', ['line', 'name', 'result', 'reason'], array_map(fn ($r) => [$r['line'], $r['name'], $r['ok'] ? 'imported' : 'skipped', $r['error'] ?? ''], $rows));
    }

    /** @return list<string> */
    private function allowedKinds(): array
    {
        return array_values(array_filter(['supplier', 'customer'], fn ($k) => Gate::allows('register', [SupplierCustomer::class, $k])));
    }
}
