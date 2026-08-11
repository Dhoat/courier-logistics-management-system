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
     * Converts a Walk-In customer to a Registered customer based on a shipment's data.
     */
    public function convertWalkInCustomer(\App\Models\Shipment $shipment): Customer
    {
        return DB::transaction(function () use ($shipment) {
            // 1. Create the new registered Customer
            $customer = $this->createCustomer([
                'name' => $shipment->sender_name_snapshot,
                'mobile' => $shipment->sender_phone_snapshot,
                'phone' => $shipment->sender_phone_snapshot,
                'email' => $shipment->sender_email_snapshot ?? $shipment->sender_phone_snapshot . '@example.com', // fallback
                'address' => $shipment->sender_address_snapshot ?? 'No address provided',
                'gst_number' => $shipment->sender_gst_snapshot,
                'credit_limit' => 0,
                'outstanding_balance' => 0,
            ]);

            // 2. Update the shipment to belong to the registered customer
            $shipment->update([
                'sender_id' => $customer->id,
                'sender_type' => \App\Enums\SenderType::REGISTERED,
                'walkin_converted_at' => now(),
            ]);

            // 3. Log Tracking
            app(\App\Services\TrackingService::class)->log(
                $shipment,
                $shipment->status->code ?? 'BOOKED',
                'Converted Walk-In to Registered Customer',
                auth()->id()
            );

            // 4. Log Audit
            app(\App\Services\AuditService::class)->log(
                $shipment,
                'converted_to_registered',
                $shipment->toArray(),
                null,
                auth()->id()
            );

            // 5. Notify
            // app(\App\Services\NotificationService::class)->notify(...)

            return $customer;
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
