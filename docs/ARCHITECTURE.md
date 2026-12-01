# Architecture

CargoTrace follows a layered structure so that HTTP handling is separated from business logic.

```mermaid
flowchart LR
    B[Browser<br/>Blade + Tailwind + Vanilla JS + Leaflet + Chart.js] -->|HTTP / fetch| R
    P[API client<br/>Postman / apps] -->|JSON + Bearer token| R
    R[Routes + Middleware<br/>auth, auth:sanctum, role, throttle] --> C[Controllers<br/>web + Api]
    C --> POL[Policies / Gates<br/>ShipmentPolicy]
    C --> S[Service layer]
    subgraph S[Service layer]
        SS[ShipmentService]
        TS[TrackingService]
        ES[EtaService]
        XS[ExceptionService]
        NS[NotificationService]
        RS[ShippingRateService]
    end
    S --> M[Eloquent models]
    M --> DB[(MySQL / SQLite)]
    S -->|Laravel HTTP Client<br/>timeout + fallback| EXT
    subgraph EXT[External services - no API key]
        W[Open-Meteo weather]
        FX[open.er-api.com exchange rates]
        NW[Google News RSS]
        MAP[OpenStreetMap / OpenSeaMap tiles, RainViewer radar]
    end
```

## Request flow (example: operator adds a tracking event)
1. `POST /api/shipments/{id}/tracking` passes `auth:sanctum`, then the controller calls `Gate::authorize('update', $shipment)` (customers get **403**).
2. The body is validated against `TrackingService::rules()`; failures return **422** JSON.
3. `TrackingService::add()` runs inside a database transaction and locks the shipment row (`lockForUpdate`) to avoid two operators racing each other. It then checks:
   - the status transition is allowed by `config/cargotrace.php` (otherwise **422**),
   - the event time is not in the future and not earlier than the latest existing event,
   - no location events are added to finished shipments (`DELIVERED` / `CANCELLED`).
4. A **new** `tracking_events` row is inserted (old rows are never changed). If the event is a status, `shipments.status` is updated; `DELIVERED` also sets `delivered_at`. If the request carries a new `estimated_arrival` and it is later than `expected_arrival`, `NotificationService` notifies the customer about the delay.
5. `AuditLog::record()` stores actor, action and entity. The API returns **201** with the new event.

Exceptions follow a similar path through `ExceptionService` (create, then `INVESTIGATING` / `RESOLVED`, with `resolved_at` stored on resolution).

## Layer responsibilities
| Layer | Location | Responsibility |
|---|---|---|
| Routes & middleware | `routes/web.php`, `routes/api.php`, `RoleMiddleware` | Authentication, role check, throttling |
| Controllers | `app/Http/Controllers` (+ `Api/`) | Validate input, authorize, call a service, shape the response |
| Policies | `app/Policies/ShipmentPolicy.php` | Who may view / create / update / delete a shipment |
| Services | `app/Services` | Business rules, DB transactions, external API calls |
| Models | `app/Models` | Relations, scopes (`visibleTo`, `filter`), casts |
| Views | `resources/views` | Blade pages, Leaflet maps, Chart.js charts |

## Business rules (all server-side)
- **Status transitions:** `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`; `CREATED`/`BOOKED` may go to `CANCELLED`. Terminal states cannot move.
- **Delay:** active shipment is delayed when `estimated_arrival > expected_arrival`. Severity: up to 6 h `LOW`, over 6 up to 24 h `MEDIUM`, over 24 h `HIGH`. Thresholds come from `DELAY_LOW_MAX` / `DELAY_MEDIUM_MAX` in `.env`.
- **Access:** admin sees everything and manages users, carriers, locations and audit logs; operator manages shipments, tracking and exceptions; customer only sees own shipments (`Shipment::visibleTo`).
- **Freight cost:** entered manually or estimated from great-circle distance, weight and mode (air uses volumetric weight), converted to IDR with live rates and a fallback rate when offline. Rates are simulated, not real carrier tariffs.

## Failure handling for external services
Every call uses a short timeout and a `try/catch`. Weather, exchange rate and news calls return cached or empty data instead of breaking the page, and the UI shows a friendly message.
