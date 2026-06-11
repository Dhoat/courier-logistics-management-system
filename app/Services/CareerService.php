<?php

namespace App\Services;

use App\Models\CareerApplication;
use Illuminate\Http\UploadedFile;

class CareerService
{
    public function storeApplication(array $data, UploadedFile $resume): CareerApplication
    {
        // Store the resume securely in the local public disk
        $path = $resume->store('resumes', 'public');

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
