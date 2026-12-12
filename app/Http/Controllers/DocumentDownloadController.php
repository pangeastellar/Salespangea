<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;

class DocumentDownloadController extends Controller
{
    public function __invoke(Document $document)
    {
        $this->authorize('view', $document);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function preview(Document $document)
    {
        $this->authorize('view', $document);

        $headers = array_filter([
            'Content-Type' => $document->mime,
        ]);

        return Storage::disk($document->disk)->response($document->path, $document->original_name, $headers, 'inline');
    }
}
