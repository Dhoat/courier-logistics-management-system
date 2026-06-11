<?php

namespace App\Services;

use App\Models\CareerApplication;
use Illuminate\Http\UploadedFile;
use App\Services\Contracts\FileScannerInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class CareerService
{
    protected FileScannerInterface $scanner;

    public function __construct(FileScannerInterface $scanner)
    {
        $this->scanner = $scanner;
    }

    public function storeApplication(array $data, UploadedFile $resume): CareerApplication
    {
        // Enforce antivirus scan check
        if (!$this->scanner->scan($resume)) {
            Log::error('Infected file upload blocked', [
                'filename' => $resume->getClientOriginalName(),
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);
            throw ValidationException::withMessages([
                'resume' => 'The uploaded file is malicious or contains a virus.'
            ]);
        }

        // Store the resume securely in the local private disk
        $path = $resume->store('resumes', 'local');

        return CareerApplication::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'position_applied' => $data['position_applied'],
            'cover_letter' => $data['cover_letter'] ?? null,
            'resume_path' => $path,
            'resume_original_name' => $resume->getClientOriginalName(),
            'resume_mime_type' => $resume->getClientMimeType(),
            'resume_size' => $resume->getSize(),
            'status' => 'PENDING',
        ]);
    }
}
