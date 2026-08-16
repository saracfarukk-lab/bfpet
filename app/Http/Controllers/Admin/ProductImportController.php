<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ProductCsvImporter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    public function __construct(
        private readonly ProductCsvImporter $importer,
        private readonly ActivityLogger $logger,
    ) {}

    public function create(): View
    {
        return view('admin.products.import', [
            'headers' => ProductCsvImporter::HEADERS,
            'maxRows' => ProductCsvImporter::MAX_ROWS,
        ]);
    }

    public function template(): StreamedResponse
    {
        $csv = $this->importer->templateCsv();

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, 'urun-ice-aktar-sablon.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'confirm' => ['accepted'],
        ]);

        try {
            $stats = $this->importer->import($request->file('csv'), $request->user()?->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['csv' => $e->getMessage()])->withInput();
        }

        $this->logger->log(
            'products.csv_imported',
            "CSV içe aktarma: {$stats['created']} oluşturuldu, {$stats['updated']} güncellendi, {$stats['skipped']} atlandı",
        );

        $message = "İçe aktarma tamam: {$stats['created']} yeni, {$stats['updated']} güncellendi";
        if ($stats['skipped'] > 0) {
            $message .= ", {$stats['skipped']} atlandı";
        }
        $message .= '.';

        $redirect = redirect()->route('admin.products.import')->with('status', $message);

        if ($stats['errors'] !== []) {
            $redirect->with('import_errors', array_slice($stats['errors'], 0, 40));
        }

        return $redirect;
    }
}
