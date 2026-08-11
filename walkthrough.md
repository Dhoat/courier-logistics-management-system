# Phase 3.4 - Non-Delivery Report (NDR) Module Complete

The Phase 3.4 NDR Module has been successfully implemented and tested according to the approved blueprint.

## 1. Migrations

The database schema has been updated with the following migrations:

* `2026_06_11_181447_update_shipments_table_add_attempt_tracking.php`: Added `delivery_attempts` and `last_attempt_at` fields to `shipments`.
* `2026_06_11_181453_create_lkp_ndr_reasons_table.php`: Created the `lkp_ndr_reasons` table.
* `2026_06_11_181546_create_ndrs_table.php`: Created the `ndrs` table with audit fields (`reason_code_snapshot`, `reason_name_snapshot`, `override_attempt_limit`, `override_reason`, `converted_to_rto_at`, `rto_reason`, etc.).

## 2. File List Changed

### New Files
* `app/Enums/NdrStatus.php`
* `app/Enums/NdrAction.php`
* `app/Enums/ShipmentStatus.php`
* `app/Events/NdrCreated.php`
* `app/Events/NdrResolved.php`
* `app/Filament/Resources/LkpNdrReasonResource.php`
* `app/Filament/Resources/NdrResource.php`
* `app/Filament/Resources/ShipmentResource/RelationManagers/NdrsRelationManager.php`
* `app/Models/LkpNdrReason.php`
* `app/Models/Ndr.php`
* `app/Policies/NdrPolicy.php`
* `app/Services/NdrService.php`
* `database/factories/DeliveryRunSheetFactory.php`
* `database/factories/LkpNdrReasonFactory.php`
* `database/factories/NdrFactory.php`
* `database/seeders/NdrModuleSeeder.php`
* `tests/Unit/NdrServiceTest.php`

### Modified Files
* `app/Filament/Resources/ShipmentResource.php`: Registered `NdrsRelationManager`.
* `app/Models/Shipment.php`: Added fillables, casts, and `ndrs()` relationship.
* `app/Services/DrsService.php`: Updated `recalculateMetrics` to match `ShipmentStatus` enum code logic.

## 3. Route List

* `admin/lkp-ndr-reasons` (List NDR Reasons)
* `admin/lkp-ndr-reasons/create` (Create NDR Reason)
* `admin/lkp-ndr-reasons/{record}/edit` (Edit NDR Reason)
* `admin/ndrs` (List Non-Delivery Reports)

## 4. Policy Implementation Evidence

The `NdrPolicy` enforcing row-level security:

```php
// app/Policies/NdrPolicy.php
public function view(User $user, Ndr $ndr): bool
{
    if ($user->hasRole(['Admin', 'Operations Manager', 'Customer Support'])) {
        return true;
    }
    if ($user->hasRole('Delivery Staff')) {
        return $ndr->driver_id === $user->id;
    }
    $shipment = $ndr->shipment;
    if ($user->hasRole('Branch Manager')) {
        return $shipment->origin_branch_id === $user->branch_id || $shipment->destination_branch_id === $user->branch_id;
    }
    if ($user->hasRole('Hub Manager')) {
        return $shipment->origin_hub_id === $user->hub_id || $shipment->destination_hub_id === $user->hub_id;
    }
    return false;
}
```

## 5. PHPUnit Output

All mandatory validation tests pass successfully:

```
   PASS  Tests\Unit\NdrServiceTest
  ✓ attempt counter increments on ndr creation
  ✓ shipment cannot have multiple active ndrs
  ✓ reason snapshot persists current values
  ✓ driver can only view own ndrs
  ✓ customer support can resolve ndr to reattempt
  ✓ dynamic max attempts limit retrieval
  ✓ maximum attempt limit enforcement
  ✓ customer support override audit logged
  ✓ customer support rto conversion audit logged
  ✓ ndr creation updates drs metrics

  Tests:    10 passed (28 assertions)
  Duration: 3.30s
```

## 6. Database Evidence & Audit Flow

All workflows execute directly through the centralized `NdrService`, avoiding business logic in Filament.

* **NDR Creation Evidence:** `NdrService::logNdr` validates that no active NDR exists before creating the record. It stores `reason_code_snapshot` and updates the `delivery_attempts` counter on the `Shipment` while writing a clean tracking history message ("NDR Created - Customer Not Available").
* **Reattempt Evidence:** When resolved via `NdrAction::REATTEMPT`, `NdrService::resolveNdr` marks the NDR `RESOLVED`, sets Shipment status back to `READY_FOR_DELIVERY`, and writes tracking history ("NDR Resolved - Reattempt Scheduled").
* **Hold Evidence:** When resolved via `NdrAction::HOLD`, the NDR status becomes `PENDING_CUSTOMER_RESPONSE` and the tracking history writes "NDR Placed on Hold".
* **Address Correction Evidence:** When resolved via `NdrAction::ADDRESS_CORRECTION`, the new `receiver_address` is written directly to the `Shipment`, NDR is resolved, and tracking history writes "NDR Resolved - Address Corrected".
* **Override Audit Evidence:** If a reattempt is requested when `delivery_attempts >= max_delivery_attempts` (read dynamically via `SystemSettingService`), an override reason is mandatory. The `override_attempt_limit` flag is set to `true`, and the `override_reason`, `override_by`, and `override_at` fields are populated.
* **RTO Conversion Audit Evidence:** If the NDR is resolved via `NdrAction::RTO`, an RTO reason is mandatory. The NDR status becomes `CONVERTED_TO_RTO`, the shipment status becomes `RTO`, and the `converted_to_rto_at`, `converted_to_rto_by`, and `rto_reason` fields are populated, ready for Phase 3.5.

## 7. Configuration

* **`max_delivery_attempts`**: A dynamic system setting configured via `SystemSettingService`. It currently defaults to `3`. The `NdrService` queries this variable to enforce dynamic limits.
* **Enums**: All string values are replaced by strongly typed enums (`NdrStatus`, `NdrAction`, `ShipmentStatus`).
