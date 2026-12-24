<?php

namespace App\Console\Commands;

use App\Models\MedicalDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackfillDocumentHashes extends Command
{
    protected $signature = 'documents:hash';

    protected $description = 'Work out the file fingerprint for documents uploaded before duplicate detection existed';

    public function handle(): int
    {
        $done = 0;
        $missing = 0;

        foreach (MedicalDocument::whereNull('file_hash')->cursor() as $document) {
            if (! Storage::exists($document->file_path)) {
                $missing++;
                continue;
            }

            $document->update(['file_hash' => hash('sha256', Storage::get($document->file_path))]);
            $done++;
        }

        $this->info("{$done} document(s) updated, {$missing} file(s) missing.");

        return self::SUCCESS;
    }
}
