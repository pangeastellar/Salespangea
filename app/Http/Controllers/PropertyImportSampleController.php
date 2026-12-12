<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Services\PropertyImporter;
use App\Support\SimpleSpreadsheet;
use Symfony\Component\HttpFoundation\Response;

class PropertyImportSampleController extends Controller
{
    public function __invoke(string $format): Response
    {
        abort_unless(auth()->user()?->can('create', Property::class), 403);
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $rows = PropertyImporter::sampleRows();

        if ($format === 'csv') {
            return response(SimpleSpreadsheet::csv($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="property-import-sample.csv"',
            ]);
        }

        return response(SimpleSpreadsheet::xlsx($rows), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="property-import-sample.xlsx"',
        ]);
    }
}
