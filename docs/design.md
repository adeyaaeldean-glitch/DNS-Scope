# Design

## System
| Part | Responsibility |
|---|---|
| `index.php`, `results.php`, `report.php`, `history.php`, `guide.php` | The five pages |
| `js/app.js` | Validation, JSON request, status text, records toggle |
| `api/lookup.php` | Coordinates a scan and returns JSON |
| `validate.php`, `dns.php`, `score.php` | Input rules, resolver queries, scoring |
| `database.php`, `report_view.php`, `layout.php` | Storage, report view, page frame |

Results reads the latest report from the PHP session. Full Report reads PostgreSQL by id.
Stored data includes points and advice; the one-line check explanations come from the current code.

JSON: `POST api/lookup.php` with `{"domain":"example.com"}` returns `{"redirect":"results.php"}`
or `{"error":"..."}` (405, 422, 404, 502).

## Use case diagram
```mermaid
flowchart LR
  user([Visitor]) --> scan((Scan domain))
  user --> history((View history))
  user --> open((Open saved report))
  scan --> resolver([DNS resolver])
  scan --> db([PostgreSQL])
  history --> db
  open --> db
```

## Sequence: scan
```mermaid
sequenceDiagram
  participant B as Browser
  participant A as lookup.php
  participant D as DNS resolver
  participant P as PostgreSQL
  B->>A: POST domain (JSON)
  A->>A: validate
  A->>D: DNS queries over HTTPS
  D-->>A: answers or failures
  A->>A: run checks and score
  A->>P: save report
  A-->>B: redirect or error (JSON)
  B->>B: open results.php
```

## Activity: scan outcome
```mermaid
flowchart TD
  input[Submit domain] --> valid{Valid?}
  valid -- no --> e1[Show validation error]
  valid -- yes --> any{Any main query answered?}
  any -- no --> e2[Show lookup error]
  any -- yes --> exists{Name exists?}
  exists -- no --> e3[Show not found]
  exists -- yes --> score[Score answered checks] --> save{Saved?}
  save -- yes --> results[Results]
  save -- no --> warn[Results with warning]
```

## Database
`database/schema.sql` is the authoritative definition.
```mermaid
erDiagram
  domain ||--o{ lookup : has
  lookup ||--o{ lookup_query : ran
  lookup ||--o{ dns_record : returned
  lookup ||--o{ security_check : scored
  domain { bigint id PK
    varchar name UK
    timestamptz first_checked }
  lookup { bigint id PK
    bigint domain_id FK
    timestamptz looked_up_at
    smallint score
    varchar status
    text error_summary }
  lookup_query { bigint id PK
    bigint lookup_id FK
    varchar record_type
    boolean succeeded }
  dns_record { bigint id PK
    bigint lookup_id FK
    varchar record_type
    text value
    bigint ttl }
  security_check { bigint id PK
    bigint lookup_id FK
    varchar name
    varchar status
    smallint points
    smallint max_points
    boolean counted
    text details
    text recommendation }
```
