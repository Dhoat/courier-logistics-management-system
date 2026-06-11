<?php

namespace App\Services;

use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Exception;

class CustomerService
{
    protected CustomerRepositoryInterface $customerRepository;

    public function __construct(CustomerRepositoryInterface $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

    /**
     * Creates a new customer ensuring no duplicate mobile or email exists.
     *
     * @param array $data
     * @return Customer
     * @throws Exception
     */
    public function createCustomer(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            // Business Logic: Check duplicates
            if (!empty($data['mobile']) && $this->customerRepository->findByMobile($data['mobile'])) {
                throw new Exception("Customer with this mobile number already exists.");
            }

            if (!empty($data['email']) && $this->customerRepository->findByEmail($data['email'])) {
                throw new Exception("Customer with this email address already exists.");
            }

            return $this->customerRepository->create($data);
        });
    }

    /**
     * Updates an existing customer.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function updateCustomer(string $id, array $data): bool
    {
        return DB::transaction(function () use ($id, $data) {
            return $this->customerRepository->update($id, $data);
        });
    }

    /**
     * Retrieves a customer by their unique ID.
     *
     * @param string $id
     * @return Customer|null
     */
    public function getCustomerById(string $id): ?Customer
    {
        return $this->customerRepository->find($id);
    }
}
