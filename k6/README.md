# Load experiments E3, E4 and E5 (k6)

This folder holds the k6 load tests for the performance experiments in the research proposal,
and the runner that executes them.

| Experiment | What it measures | Load | Dataset | Model(s) | Workload |
|---|---|---|---|---|---|
| **E3** latency | p50, p95 and p99 response time per core operation | 50 concurrent users, constant | 1, 10, 50 and 100 schools | Shared schema + RLS | `core` |
| **E4** throughput | Requests/s, latency and error rate per concurrency level | 10 → 50 → 100 → 200 → 300 → 400 → 500 users | 100 schools | Shared schema + RLS | `core` |
| **E5** isolation comparison | E3 and E4 repeated on both isolation models | as E3 and E4 | as E3 and E4 | RLS **and** schema per tenant | `e5` |

Every configuration runs **5 times**. Each run has a warm-up and a cool-down that are excluded
from the results.

## Workloads

Each virtual user repeats: pick an operation, send it to one school's API, then think for a
uniformly random 0.5–1.5 s. Operations follow a fixed weight table, and every virtual user cycles
through all 100 slots every 100 iterations, so each user's mix is exact. Schools are visited
round-robin, and each request uses the role a real user of that endpoint would have. Every request
is tagged with its endpoint, so results are reported per operation.

**`core`** (E3, E4): the five core modules of the proposal; 82% reads, 18% writes.

| Operation | Endpoint | Role | Weight |
|---|---|---|---|
| Current user | `GET /me` | admin / teacher / parent / pupil | 8 |
| Classes | `GET /classes` | admin | 6 |
| Pupils of a class | `GET /pupils?class=…` | teacher | 12 |
| One pupil | `GET /pupils/{pupil}` | teacher | 10 |
| Enrol a pupil | `POST /pupils` | admin | 2 |
| Class register | `GET /classes/{class}/attendance` | teacher | 10 |
| Take attendance (5 pupils) | `POST /classes/{class}/attendance` | teacher | 6 |
| Scores | `GET /classes/{c}/subjects/{s}/terms/{t}/scores` | teacher | 10 |
| Enter scores (5 pupils) | `PUT …/scores` | teacher | 6 |
| Invoices | `GET /invoices` | parent | 12 |
| Announcements | `GET /announcements` | parent | 12 |
| Post an announcement (to staff) | `POST /announcements` | admin | 2 |
| Log in, then log out | `POST` and `DELETE /auth/token` | admin | 4 |

**`e5`** (E5): only the endpoints the schema-per-tenant comparator covers (authentication,
enrolment and grading; the same application run with `TENANCY_ISOLATION=schema`, one PostgreSQL
schema per school); 82% reads.

| Operation | Weight |
|---|---|
| `GET /me` | 15 |
| `GET /classes` | 10 |
| `GET /pupils?class=…` | 22 |
| `GET /pupils/{pupil}` | 20 |
| `POST /pupils` | 3 |
| `GET …/scores` | 15 |
| `PUT …/scores` | 12 |
| Log in, then log out | 3 |

**Enrolments** each consume a spare (not yet enrolled) student profile, because a profile can only
be enrolled once. `research:seed --spare-profiles` creates them. Each run reports how many it used
per school, and the next run on the same dataset starts after them. A run that ran out would say so
(`skipped_for_lack_of_profiles`); the runner sizes the pool with a 50% margin.

## Load plans

Each run is one continuous k6 scenario. A timeline tags every iteration with its phase, and only
`phase=measure` is analysed.

- **E3:** warm-up 30 s → measure 180 s → cool-down 30 s (ramp down to 0), at 50 users.
- **E4:** warm-up 30 s at 10 users. Then, for each level, a 5 s transition (not measured) followed by
  a 60 s measured plateau. Cool-down 30 s. Throughput is computed per plateau.

## Running

The runner does everything: experiment profile, databases, seeding, runs, results.

```bash
k6/run-experiments.sh                         # full campaign: E3 + E4 + E5, 5 runs each (several hours)
k6/run-experiments.sh --experiments e3        # only E3
k6/run-experiments.sh --experiments e5 --scales 100 --runs 5
k6/run-experiments.sh --quick                 # 2-minute smoke test of the harness (tiny dataset, 1 run)
```

Options: `--experiments e3,e4,e5`, `--scales 1,10,50,100`, `--e4-scale 100`, `--runs 5`,
`--campaign NAME`, `--no-seed` (reuse the seeded data), `--no-restore` (leave the experiment profile
running).

What it does:

1. Starts the **experiment profile** (`k6/compose.experiment.yaml`). This sets Telescope, Pulse and
   debug mode off, disables rate limits, uses 8 fixed Octane workers with no file watcher, and puts
   each model on its own clean database: `tutorsark_rls` for shared schema + RLS and
   `tutorsark_schema` for the comparator. It also stops `reverb` and `scheduler`.
2. Creates, migrates and seeds the two databases if needed. Your development database
   (`tutorsark`) is not touched.
3. For each scale point, reseeds each model's database with exactly that many schools. Both use the
   same options and `--seed`, so the datasets are identical in shape. Then it runs `VACUUM ANALYZE`.
4. Runs every configuration once per repetition, alternating the two models in E5, so gradual
   changes in the machine's state affect every configuration equally. Only the measured model's web
   container runs during a measurement.
5. Restores the development stack (`docker compose up -d`). If you use `sail npm run dev`, start it
   again afterwards.

Approximate durations for a full campaign: each E3 run takes about 4 min and each E4 run about
9.5 min. With 5 runs that is roughly 1 h per E3 scale point (three configurations) and 2.5 h for the
E4 set, plus seeding. Plan for 7–8 hours, or run experiments separately.

### Running k6 by hand

```bash
docker compose run --rm k6 run scripts/e3-latency.js \
  -e MODEL=rls -e MIX=core -e TARGET_URL=http://laravel.test:8000 \
  -e MANIFEST=/datasets/dataset-research.json -e OUT_DIR=/k6/results/manual
```

All settings are environment variables; see `lib/config.js`.

## Results

`k6/results/<campaign>/` (git-ignored) contains:

| File | Content |
|---|---|
| `<experiment>_<model>_<mix>_s<scale>_r<run>.json` | One run: configuration, dataset, load plan, enrolment accounting, results rows |
| `<experiment>_<model>_<mix>_s<scale>_r<run>.csv` | The same results rows as CSV |
| `results.csv` | Every row of every run, for analysis (pandas, R, Excel) |
| `environment.txt` | Git commit, CPU/memory, Docker, k6, PostgreSQL, PHP and FrankenPHP versions, worker settings |
| `manifest-<model>-s<scale>.json` | The dataset manifest each scale point used |
| `run.log` | Runner log, including seeding output |

Result rows (`scope`): `overall` is the whole measurement phase, `endpoint` is one operation, and
`stage` is one E4 concurrency level. Columns: `requests`, `throughput_rps`, `error_rate` (share of
responses other than 200/201/204), `failed_requests`, and `avg/p50/p90/p95/p99/max_ms`.

## Files

| File | Purpose |
|---|---|
| `scripts/e3-latency.js` | E3 (and E5 latency with `MIX=e5`) |
| `scripts/e4-throughput.js` | E4 (and E5 throughput with `MIX=e5`) |
| `lib/config.js` | All run settings (environment variables) |
| `lib/dataset.js` | Loads the `research:seed` manifest, shared by all virtual users |
| `lib/workload.js` | Endpoints, roles, request mixes, enrolment profile allocation |
| `lib/plan.js` | Load plans and phase/stage tagging |
| `lib/summary.js` | Per-endpoint and per-stage statistics, JSON/CSV export |
| `compose.experiment.yaml` | Experiment profile for the Sail stack |
| `run-experiments.sh` | Campaign runner |

## Threats to validity

- **Shared machine.** The load generator, PHP workers and PostgreSQL share one machine (8 CPUs,
  about 7.6 GB RAM under WSL2 and Docker Desktop). Absolute numbers are specific to this machine.
  The comparison between models is fair because both run under identical conditions, alternated.
- **Think time.** With 0.5–1.5 s of think time per user, offered load scales with the number of
  users. E4 shows where throughput stops growing (saturation), not a theoretical maximum.
- **Data drift between repetitions.** Writes (scores, attendance, enrolments, announcements)
  accumulate across the 5 runs at a scale point. They are small relative to the dataset (for
  example, a few hundred enrolments against 500 pupils per school).
- **Worker recycling.** Each Octane worker restarts after 500 requests, as in production, for both
  models alike.
