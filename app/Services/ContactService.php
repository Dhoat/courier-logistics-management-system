<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactService
{
    public function storeMessage(array $data): ContactMessage
    {
        return ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'PENDING',
        ]);
    }
}
