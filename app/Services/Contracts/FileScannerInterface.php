<?php

namespace App\Services\Contracts;

use Illuminate\Http\UploadedFile;

interface FileScannerInterface
{
    /**
     * Scan an uploaded file for malware/viruses.
     *
     * @param UploadedFile $file
     * @return bool Returns true if the file is clean/safe, false if infected/malicious.
     */
    public function scan(UploadedFile $file): bool;
}
