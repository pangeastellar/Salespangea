<?php

namespace App\Http\Controllers;

use App\Services\LeadCsvImporter;
use App\Support\SimpleSpreadsheet;
use Symfony\Component\HttpFoundation\Response;

class LeadImportSampleController extends Controller
{
    public function __invoke(): Response
    {
        abort_unless(auth()->user()?->can('leads.create'), 403);

        return response(SimpleSpreadsheet::csv(LeadCsvImporter::sampleRows()), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="lead-import-sample.csv"',
        ]);
    }
}
