<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\LkpStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use App\Jobs\CreateAuditLogJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        $this->artisan('db:seed', ['--class' => 'StatusSeeder']);
    }

    public function test_audit_log_created_on_shipment_create()
    {
        Queue::fake();

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $customer = Customer::factory()->create();
        
        $shipment = Shipment::factory()->create([
            'sender_id' => $customer->id,
            'awb_number' => 'AWB12345678'
        ]);

        Queue::assertPushed(CreateAuditLogJob::class, function ($job) {
            return $job->logData['module'] === 'Shipment' &&
                   $job->logData['action'] === 'CREATE' &&
                   $job->logData['entity_id'] === 'AWB12345678';
        });
    }

    public function test_audit_log_created_on_status_change()
    {
        Queue::fake();

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $customer = Customer::factory()->create();
        $status = LkpStatus::where('code', 'BOOKED')->first();
        $newStatus = LkpStatus::where('code', 'MANIFESTED')->first();
        
        $shipment = Shipment::factory()->create([
            'sender_id' => $customer->id,
            'status_id' => $status->id,
        ]);

        $shipment->update(['status_id' => $newStatus->id]);

        Queue::assertPushed(CreateAuditLogJob::class, function ($job) use ($newStatus) {
            return $job->logData['action'] === 'STATUS_CHANGE' &&
                   $job->logData['new_values']['status_id'] === $newStatus->id;
        });
    }

    public function test_audit_log_created_on_login()
    {
        Queue::fake();

        $user = User::factory()->create();

        event(new Login('web', $user, false));

        Queue::assertPushed(CreateAuditLogJob::class, function ($job) use ($user) {
            return $job->logData['module'] === 'Authentication' &&
                   $job->logData['action'] === 'LOGIN' &&
                   $job->logData['entity_id'] === $user->id;
        });
    }

    public function test_sensitive_fields_masked()
    {
        $service = app(\App\Services\AuditService::class);
        
        Queue::fake();

        $service->log('User', 'UPDATE', User::class, '123', null, ['password' => 'secret123']);

        Queue::assertPushed(CreateAuditLogJob::class, function ($job) {
            return $job->logData['new_values']['password'] === '********';
        });
    }

    public function test_audit_logs_immutable()
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $this->actingAs($user);

        $log = AuditLog::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'module' => 'Test',
            'action' => 'CREATE'
        ]);

        $this->assertFalse($user->can('update', $log));
        $this->assertFalse($user->can('delete', $log));
    }

    public function test_queue_processing_successful()
    {
        $job = new CreateAuditLogJob([
            'id' => \Illuminate\Support\Str::uuid(),
            'module' => 'Test',
            'action' => 'CREATE'
        ]);

        $job->handle();

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'Test',
            'action' => 'CREATE'
        ]);
    }
}
