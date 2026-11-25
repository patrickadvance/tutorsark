# E5 comparator: schema-per-tenant isolation

This document describes the comparator used in experiment E5 (isolation-strategy comparison).
E5 repeats the latency (E3) and throughput (E4) measurements on a second tenancy model, so the
cost of the primary model's isolation can be compared with an alternative.

| | Primary model (shared schema) | Comparator (schema per tenant) |
|---|---|---|
| Where a school's rows live | Shared `public` tables, one `school_id` column | A PostgreSQL schema per school, `school_<id>` |
| Database-level isolation | Row-Level Security policy on every tenant table | `search_path` selects the school's schema |
| Per-request switch | `SET ROLE tutorsark_app` and `set_config('app.current_school_id', …)` | `SET search_path TO school_<id>, public` |
| Per-request reset | `RESET ROLE` and clearing the tenant setting | `SET search_path TO public` |
| Selected by | `TENANCY_ISOLATION=rls` (default) | `TENANCY_ISOLATION=schema` |

## Design: same application, one variable

The comparator is not a separate program. It is the same Laravel application, with the same
routes, controllers, validation, policies, role-based access control, Sanctum authentication and
Octane/FrankenPHP workers. Only the tenancy bootstrapper that runs when a school is identified
differs:

- `PostgresRowLevelSecurityBootstrapper` (primary model) restricts the session to the school
  through Row-Level Security.
- `PostgresSchemaBootstrapper` (comparator) points the session's `search_path` at the school's
  schema.

Because everything else is identical, a difference in latency or throughput between the two runs
can be attributed to the isolation mechanism rather than to different code paths. Application-level
safeguards (the `school_id` query scopes, school membership checks, policies) are active in both
models.

## Workflows and endpoints covered

As the proposal specifies, the comparator covers authentication and two representative workflows:
enrolment and grading. These endpoints are tested against the comparator (see Tests below) and are
the ones E5 measures. All paths are relative to `http://{school}.localhost:{port}/api/v1`.

| Workflow | Method and path | Purpose | Reads and writes |
|---|---|---|---|
| Authentication | `POST /auth/token` | Issue a Sanctum token for a school member | Users (shared), token row (shared) |
| Authentication | `GET /me` | Authenticated user, school and roles | Users, roles, permissions (shared) |
| Authentication | `DELETE /auth/token` | Revoke the current token | Token row (shared) |
| Enrolment | `GET /classes` | Academic classes with pupil counts | `academic_classes`, `academic_students` |
| Enrolment | `GET /pupils` | Paginated pupils (filters: class, status, search) | `academic_students`, `academic_classes`, users |
| Enrolment | `GET /pupils/{pupil}` | One pupil (another school's pupil gives 404) | as above |
| Enrolment | `POST /pupils` | Enrol a student profile into a class | `academic_students`, `student_profiles`, role assignment, fee invoices for active terms |
| Grading | `GET /classes/{class}/subjects/{subject}/terms/{term}/scores` | A class's scores for one subject and term | `scores`, `academic_students` |
| Grading | `PUT /classes/{class}/subjects/{subject}/terms/{term}/scores` | Record scores, then recompute subject results | `scores`, `subject_results`, `score_types`, `grading_systems`, `grading_scales` |

The remaining `/api/v1` endpoints (attendance, invoices, announcements, audit logs) run on the
comparator as well, because the code is shared, but they are **not** covered: they are not tested
against it and E5 draws no conclusions about them.

### Why these workflows

- **Authentication** runs on every request (token lookup, school membership, role and permission
  loading), so it is part of every other measurement as well.
- **Enrolment** is read-heavy: list and detail queries that join several school tables.
- **Grading** is write-heavy: a bulk upsert of scores followed by computing results.

Together they exercise reads, joins and writes on school data, which is where the two isolation
models differ.

## Which tables each school schema holds

Each school schema holds **45 tables**:

- **42 tables with a `school_id` column**: exactly the set that Row-Level Security protects in the
  primary model (`RowLevelSecurity::tenantTables()`).
- **3 tables without `school_id` that reference one of the above through a foreign key**:
  `departmentables`, `subject_allocation_textbook` and `invoice_payments`. They belong to a school
  through the row they reference, so they must sit next to it. The rule is applied transitively.

The copies keep the columns, defaults, indexes and check constraints of the `public` table. Foreign
keys are recreated so that they point at the school's own copy of a school-owned table and at the
shared `public` table otherwise (for example `users`).

**Shared catalog rows.** Six of the 42 tables also hold platform-wide rows with no `school_id`:
`subjects`, `grading_systems`, `grading_scales`, `fee_types`, `student_traits` and
`role_assignments`. In the primary model every school may read these rows. In the comparator they
are copied into each school's schema when the schema is created, so every school starts with the
same reference data.

**Everything else stays shared in `public`** and is reached through the `search_path` fallback:
`schools`, `domains`, `users`, `personal_access_tokens`, roles and permissions, sessions, cache, and
plans and subscriptions. Tokens are therefore shared in both models. A token cannot be used on
another school's domain because the user's school scope does not resolve outside the user's own
school, so the request returns 401 in both models.

## Lifecycle

| Event | Primary model | Comparator |
|---|---|---|
| School created | Rows go into the shared tables | `ProvisionTenantSchema` creates `school_<id>` and its 45 tables before any setup job runs |
| Request for a school | RLS role and tenant setting applied | `search_path` set to the school's schema |
| End of request, task or tick (Octane) | `ResetTenantContext` ends tenancy and resets the session | Same listener: `search_path` back to `public` |
| Database reconnect | Tenant context re-applied | `search_path` re-applied |
| School deleted | Rows cascade-deleted | `DropTenantSchema` drops the schema |

## Running the comparator

The comparator runs on the same Sail stack (same PostgreSQL server, same image, same Octane
settings) as its own service and database:

| | Primary | Comparator |
|---|---|---|
| Compose service | `laravel.test` | `laravel.schema` |
| URL | `http://{school}.localhost` (port 80) | `http://{school}.localhost:8081` (`SCHEMA_APP_PORT`) |
| Database | `tutorsark` | `tutorsark_schema` |
| Dataset manifest | `storage/app/private/research/dataset-{prefix}.json` | `…/dataset-{prefix}-schema.json` |

The database is created by `database/pgsql/create-comparator-database.sql` when the PostgreSQL
volume is first initialised. On an existing volume, create it once by hand:

```bash
./vendor/bin/sail exec -T pgsql sh -c 'psql -U "$POSTGRES_USER" -d postgres -f -' \
  < database/pgsql/create-comparator-database.sql
```

Prepare it and generate the same dataset shape as the primary model (same options and `--seed`):

```bash
./vendor/bin/sail up -d laravel.schema
./vendor/bin/sail exec laravel.schema php artisan migrate --seed --force
./vendor/bin/sail exec laravel.schema php artisan research:seed --schools=100 --pupils=500 --tokens --fresh
```

The `research:seed` command writes the manifest with `"isolation": "schema"` and base URLs on port
8081. Run the primary model's dataset with the same options in `laravel.test`.

For measurements, run one model at a time, with the other web container stopped, so both get the
same CPU and memory. Set `OCTANE_WATCH` to empty so file changes cannot restart workers during a
run.

## Tests

`tests/Feature/Research/SchemaPerTenantTest.php` (PostgreSQL suite) checks that:

- every school gets a schema holding exactly the 45 school-owned tables;
- catalog rows are copied into new schools, and school rows never land in `public` or in another
  school's schema;
- foreign keys bind to the school's own tables and to shared `public` tables;
- the schema is dropped with its school;
- `search_path` switches while tenancy is active and is restored afterwards;
- each covered endpoint works end to end, with rows stored only in the owning school's schema
  (authentication, enrolment and grading);
- after an Octane request the next request starts on `public`, with no school schema left on the
  `search_path`.

## Limitations and threats to validity

- **Reduced scope.** Only the endpoints listed above are covered; E5 conclusions are limited to
  these workflows, as the proposal states.
- **Different enforcement strength.** RLS is enforced by the database even if application code
  omits a filter. A `search_path` only selects default tables: code that names another schema
  explicitly (`school_7.scores`) is not stopped. The comparator is therefore compared on
  performance, not on isolation strength, and the E1 isolation experiment is run only on the
  primary model.
- **Shared ID sequences.** Copies keep the `public` table's column defaults, so IDs stay unique
  across schools. This mirrors the primary model and keeps the generated datasets identical in
  shape.
- **Schema changes.** Existing school schemas are not migrated when `public` tables change. The
  comparator is rebuilt from a fresh database (`migrate` followed by `research:seed --fresh`).
- **Catalog growth.** With 100 schools the comparator holds about 4,500 tables plus their indexes.
  This growth is inherent to schema-per-tenant designs and is part of what E5 observes.
- **Provisioning cost.** Creating a school runs DDL for 45 tables, so generating the comparator
  dataset is slower than for the primary model. This affects setup time only, not the measured
  requests.
- **No queue worker on the comparator stack.** The covered endpoints dispatch no queued work, so
  this does not affect the measurements.
