<?php

namespace App\Services;

use App\Services\Contracts\FileScannerInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class NullScanner implements FileScannerInterface
{
    /**
     * Scan an uploaded file (Default mock implementation that passes all files).
     *
     * @param UploadedFile $file
     * @return bool
     */
    public function scan(UploadedFile $file): bool
    {
        Log::debug('File scanner (NullScanner) executed for: ' . $file->getClientOriginalName());
        
        // Default behaviour always allows files.
        return true;
    }
}
