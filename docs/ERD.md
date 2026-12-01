# Entity Relationship Diagram

Rendered automatically by GitHub (Mermaid). Source of truth: `database/migrations/`.

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "is customer of (customer_id)"
    USERS ||--o{ SHIPMENTS : "creates (created_by)"
    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "is origin (origin_id)"
    LOCATIONS ||--o{ SHIPMENTS : "is destination (destination_id)"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "has history of"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "may have"
    LOCATIONS |o--o{ TRACKING_EVENTS : "happens at (optional)"
    USERS |o--o{ TRACKING_EVENTS : "recorded by"
    USERS |o--o{ SHIPMENT_EXCEPTIONS : "reported by"
    USERS |o--o{ AUDIT_LOGS : "performs"
    USERS ||--o{ NOTIFICATIONS : "receives (polymorphic notifiable)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "owns (Sanctum)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password "hashed"
        string role "admin | operator | customer"
    }
    CARRIERS {
        bigint id PK
        string name UK
        string code UK
        bool active
    }
    LOCATIONS {
        bigint id PK
        string name UK
        string country_code
        string type "port | airport | warehouse"
        decimal latitude
        decimal longitude
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        string transport_mode "sea | air"
        decimal weight_kg
        bigint freight_cost_idr
        datetime expected_arrival
        datetime estimated_arrival
        string status "indexed"
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string event_type
        datetime occurred_at
        bool is_exception
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity "LOW | MEDIUM | HIGH"
        string status "OPEN | INVESTIGATING | RESOLVED"
        datetime detected_at
        datetime resolved_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json meta
    }
    NOTIFICATIONS {
        uuid id PK
        string notifiable_type
        bigint notifiable_id
        datetime read_at
    }
```

## Cardinality and design decisions

| Relationship | Cardinality | Why |
|---|---|---|
| User (customer) → Shipments | 1 : N | A customer owns many shipments; each shipment has exactly one customer. This is also the basis of customer-only access (`Shipment::visibleTo`). |
| Carrier → Shipments | 1 : N | One carrier handles many shipments. |
| Location → Shipments (origin / destination) | 1 : N twice | `shipments` has two foreign keys to `locations`. A location can be origin of many shipments and destination of many others. `destination_id` must differ from `origin_id` (validation). |
| Shipment → Tracking events | 1 : N | History is append-only. A new status adds a row, old rows are never overwritten, so the timeline is a faithful audit trail. Index `(shipment_id, occurred_at)` serves the chronological query. |
| Shipment → Exceptions | 1 : N | A shipment can have several incidents over its life, each with its own severity, status, `detected_at` and `resolved_at`. |
| Shipment → Items | 1 : N | Cargo lines per shipment. Deleted together with the shipment (`cascadeOnDelete`). |
| User → Audit logs | 1 : N (optional) | `user_id` is `nullOnDelete`: the log must outlive the user. |
| User → Notifications | 1 : N (polymorphic) | Laravel's standard notification table; `notifiable` can be any model. |

Other decisions:
- **Current status is stored on `shipments.status`** (indexed) for fast filtering and dashboards, while the full history lives in `tracking_events`. `TrackingService` keeps both in sync inside a database transaction.
- **Status transitions are rules, not columns.** Allowed transitions are defined in `config/cargotrace.php` and enforced in the service layer, so they are testable and configurable per group scenario.
- **Foreign keys on actors** (`created_by`, `reported_by`) use `nullOnDelete` so history survives user removal. No soft delete was needed.
- **Freight cost is stored per shipment** (`freight_cost_idr`) instead of being recomputed, so past transactions keep their value when exchange rates change.
- **Unique constraints:** `shipment_number`, `users.email`, `carriers.name`, `carriers.code`, `locations.name`.
