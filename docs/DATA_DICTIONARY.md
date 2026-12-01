# Data Dictionary

All tables also have `created_at` / `updated_at` unless noted. Types follow the Laravel migrations.

## users
| Column | Type | Null | Notes |
|---|---|---|---|
| id | bigint PK | no | |
| name | string | no | |
| email | string | no | Unique |
| password | string | no | Bcrypt hash, never returned by the API (`$hidden`) |
| role | string | no | `admin`, `operator`, `customer`. Not mass-assignable from public registration (always `customer`) |
| remember_token | string | yes | |

## carriers
| Column | Type | Null | Notes |
|---|---|---|---|
| id | bigint PK | no | |
| name | string | no | Unique |
| code | string(10) | no | Unique, alphanumeric |
| contact_email | string | yes | |
| active | boolean | no | Default true |

## locations
| Column | Type | Null | Notes |
|---|---|---|---|
| id | bigint PK | no | |
| name | string | no | Unique |
| city, country | string | no | |
| country_code | string(2) | no | ISO 3166-1 alpha-2 |
| type | string(20) | no | `port` (default), `airport`, `warehouse`. Sea shipments use ports, air shipments use airports, warehouses fit both |
| latitude, longitude | decimal(10,7) | no | Decimal degrees, WGS84 |

## shipments
| Column | Type | Null | Notes |
|---|---|---|---|
| id | bigint PK | no | |
| shipment_number | string(30) | no | Unique, generated (`SHP-...`) |
| customer_id | FK users | no | Owner; drives customer access |
| carrier_id | FK carriers | no | |
| origin_id, destination_id | FK locations | no | Must differ |
| cargo_type | string | no | |
| transport_mode | string(10) | no | `sea` (default) or `air` |
| weight_kg | decimal(12,2) | no | |
| volume_cbm | decimal(10,2) | no | Default 0 |
| freight_cost_idr | bigint | yes | Rupiah. Entered manually or estimated from distance, weight and mode |
| expected_departure, expected_arrival | datetime | no | Plan. Arrival must be after departure |
| estimated_arrival | datetime | yes | Latest ETA. If later than `expected_arrival`, the shipment is delayed |
| status | string(20) | no | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`, `CANCELLED`. Indexed |
| delivered_at | datetime | yes | Set on delivery |
| created_by | FK users | yes | `nullOnDelete` |

## shipment_items
| Column | Type | Null | Notes |
|---|---|---|---|
| shipment_id | FK shipments | no | `cascadeOnDelete` |
| description | string | no | |
| quantity | unsigned int | no | Default 1 |
| weight_kg | decimal(12,2) | no | Default 0 |

## tracking_events (append-only history)
| Column | Type | Null | Notes |
|---|---|---|---|
| shipment_id | FK shipments | no | `cascadeOnDelete` |
| event_type | string(30) | no | Status name or `LOCATION_UPDATE` / exception type |
| occurred_at | datetime | no | When it happened (not when it was entered) |
| location_id | FK locations | yes | `nullOnDelete` |
| latitude, longitude | decimal(10,7) | yes | Both or neither (`required_with`) |
| description | text | yes | |
| is_exception | boolean | no | Separates exception events from normal ones in the timeline |
| created_by | FK users | yes | Who recorded the event |

Index: `(shipment_id, occurred_at)`.

## shipment_exceptions
| Column | Type | Null | Notes |
|---|---|---|---|
| shipment_id | FK shipments | no | |
| type | string(30) | no | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| severity | string(10) | no | `LOW`, `MEDIUM`, `HIGH` |
| status | string(20) | no | `OPEN` (default), `INVESTIGATING`, `RESOLVED`. Indexed |
| description | text | yes | |
| detected_at | datetime | no | |
| resolved_at | datetime | yes | Set when status becomes `RESOLVED` |
| reported_by | FK users | yes | |

## audit_logs
| Column | Type | Null | Notes |
|---|---|---|---|
| user_id | FK users | yes | Actor, `nullOnDelete` |
| action | string(50) | no | e.g. `shipment.update` |
| entity_type, entity_id | string(50), bigint | yes | The affected record. Indexed together |
| meta | json | yes | Extra context |

## notifications (Laravel standard)
`id` uuid PK, `type`, `notifiable_type` + `notifiable_id` (polymorphic), `data` (text/JSON), `read_at`.

## Framework tables
`personal_access_tokens` (Sanctum API tokens), `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.
