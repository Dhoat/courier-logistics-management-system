<?php

namespace App\Services;

use App\Models\FranchiseApplication;

class FranchiseService
{
    public function storeApplication(array $data): FranchiseApplication
    {
        return FranchiseApplication::create([
            'applicant_name' => $data['applicant_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city' => $data['city'],
            'state' => $data['state'],
            'investment_budget' => $data['investment_budget'] ?? null,
            'additional_info' => $data['additional_info'] ?? null,
            'status' => 'PENDING',
        ]);
    }
}
