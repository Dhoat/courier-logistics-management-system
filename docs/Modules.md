# Modules Directory

## Implemented Modules

1. **Shipment Management**
   - Handles the lifecycle of an AWB (Booking -> Hub -> Delivery).
   - Core Entities: `Shipment`, `ShipmentScan`, `DeliveryPod`.

2. **Network Management**
   - Defines the geographical hierarchy.
   - Core Entities: `Zone`, `City`, `Branch`, `Hub`.

3. **User & Identity Management**
   - Sanctum-based API authentication.
   - Spatie Roles & Permissions for Admin users.

4. **Tracking Engine**
   - Centralized immutable ledger of status updates (`TrackingHistory`).
   - Triggered by `TrackingService` during scan events.

5. **Consolidation**
   - Manifests (Branch to Hub, Hub to Branch).
   - Bagging (Grouping shipments inside a manifest).

## Planned Modules
- Financials & Invoicing (Phase 3)
- COD Remittance
- Return to Origin (RTO)
- Driver Fleet Management
