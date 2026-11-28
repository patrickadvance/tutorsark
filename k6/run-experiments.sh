#!/usr/bin/env bash
#
# Runs the load experiments of the research proposal (E3, E4, E5) end to end:
#
#   E3  latency (p50/p95/p99) per core operation at 1, 10, 50 and 100 schools, 50 concurrent users
#   E4  throughput and error rate while ramping 10 -> 500 concurrent users, at 100 schools
#   E5  E3 and E4 repeated with the comparator workload on BOTH isolation models
#       (shared schema + RLS vs schema per tenant), alternating models within each repetition
#
# Every configuration runs RUNS times (default 5). For each scale point both research databases
# are reseeded with exactly that many schools (same --seed, same shape), then vacuumed/analysed.
# Results: k6/results/<campaign>/ (one JSON + CSV per run, results.csv with every row, the
# environment, the manifests and a log). See k6/README.md.
#
# Usage: k6/run-experiments.sh [--experiments e3,e4,e5] [--scales 1,10,50,100] [--e4-scale 100]
#                              [--phase all|latency|throughput] [--runs 5] [--runs-from 1]
#                              [--campaign NAME] [--reseed] [--no-restore] [--quick]
#
# Every run starts from an identical copy of the seeded dataset: after seeding a scale point the
# database is saved as a snapshot (tutorsark_rls_s<scale>, tutorsark_schema_s<scale>) and restored
# before each run, so the repetitions are independent. Snapshots are reused by later invocations,
# which lets a campaign run in groups (same --campaign), e.g. one scale point or phase at a time.
set -euo pipefail

cd "$(dirname "$0")/.."

EXPERIMENTS="e3,e4,e5"
SCALES="1,10,50,100"
E4_SCALE=100
RUNS=5
CAMPAIGN="$(date +%Y%m%d-%H%M%S)"
PHASE=all
RUNS_FROM=1
RESEED=0
RESTORE=1
QUICK=0

# Dataset shape per school (proposal: 500 pupils, 30 teachers), identical for both models.
PUPILS=500 TEACHERS=30 PARENTS=100 CLASSES=10 SUBJECTS=6 DAYS=10 RANDOM_SEED=2026 PREFIX=research

while [[ $# -gt 0 ]]; do
    case "$1" in
        --experiments) EXPERIMENTS="$2"; shift 2 ;;
        --scales) SCALES="$2"; shift 2 ;;
        --e4-scale) E4_SCALE="$2"; shift 2 ;;
        --runs) RUNS="$2"; shift 2 ;;
        --campaign) CAMPAIGN="$2"; shift 2 ;;
        --phase) PHASE="$2"; shift 2 ;;          # latency (E3 + E5 latency) | throughput (E4 + E5 throughput) | all
        --runs-from) RUNS_FROM="$2"; shift 2 ;;  # first repetition to run (for splitting repetitions across groups)
        --reseed) RESEED=1; shift ;;             # regenerate the scale point's snapshot even if it exists
        --no-restore) RESTORE=0; shift ;;
        --quick) QUICK=1; shift ;;   # smoke test of the harness: tiny dataset, short runs, 1 run
        -h|--help) sed -n '2,20p' "$0"; exit 0 ;;
        *) echo "Unknown option: $1" >&2; exit 1 ;;
    esac
done

K6_TIMING=()
if [[ $QUICK -eq 1 ]]; then
    PUPILS=20 TEACHERS=3 PARENTS=5 CLASSES=2 SUBJECTS=2 DAYS=2 RUNS=1
    SCALES="${SCALES/1,10,50,100/2}"; E4_SCALE=2
    K6_TIMING=(-e E3_VUS=5 -e E3_WARMUP=5 -e E3_DURATION=20 -e E3_COOLDOWN=5
               -e E4_STAGES=2,5,10 -e E4_STAGE_DURATION=15 -e E4_WARMUP=5 -e E4_COOLDOWN=5)
fi

has() { [[ ",$EXPERIMENTS," == *",$1,"* ]]; }

COMPOSE=(docker compose -f compose.yaml -f k6/compose.experiment.yaml)
OUT="k6/results/$CAMPAIGN"
mkdir -p "$OUT"
LOG="$OUT/run.log"

log() { echo "[$(date '+%F %T')] $*" | tee -a "$LOG"; }

service_for() { [[ $1 == rls ]] && echo laravel.test || echo laravel.schema; }
database_for() { [[ $1 == rls ]] && echo tutorsark_rls || echo tutorsark_schema; }
manifest_for() { [[ $1 == rls ]] && echo "dataset-$PREFIX.json" || echo "dataset-$PREFIX-schema.json"; }

psql_in() { "${COMPOSE[@]}" exec -T pgsql sh -c "psql -U \"\$POSTGRES_USER\" -d $1 -Atc \"$2\""; }

wait_for_web() {
    local service=$1
    for _ in $(seq 1 60); do
        # Any HTTP answer means Octane is serving (the database may not be migrated yet).
        local code
        code=$("${COMPOSE[@]}" exec -T "$service" sh -c 'curl -s -o /dev/null -w "%{http_code}" -H "Host: localhost" http://127.0.0.1:8000/' 2>/dev/null || true)
        if [[ -n $code && $code != 000 ]]; then return 0; fi
        sleep 2
    done
    log "ERROR: $service did not become ready"; exit 1
}

# Only the measured model's web container runs during a measurement (equal CPU and memory).
activate() {
    local model=$1
    if [[ $model == rls ]]; then
        "${COMPOSE[@]}" stop laravel.schema >/dev/null 2>&1 || true
        "${COMPOSE[@]}" up -d laravel.test queue >/dev/null 2>&1
    else
        "${COMPOSE[@]}" stop laravel.test queue >/dev/null 2>&1 || true
        "${COMPOSE[@]}" up -d laravel.schema >/dev/null 2>&1
    fi
    wait_for_web "$(service_for "$model")"
}

# ── Which (experiment, mix, model) runs happen at which scale ────────────────────
MODELS=()
{ has e3 || has e4 || has e5; } && MODELS+=(rls)
has e5 && MODELS+=(schema)

plan_for_scale() { # prints "experiment script mix model" lines
    local scale=$1
    if [[ $PHASE != throughput && ",$SCALES," == *",$scale,"* ]]; then
        has e3 && echo "e3 e3-latency.js core rls"
        has e5 && { echo "e5-e3 e3-latency.js e5 rls"; echo "e5-e3 e3-latency.js e5 schema"; }
    fi
    if [[ $PHASE != latency && $scale == "$E4_SCALE" ]]; then
        has e4 && echo "e4 e4-throughput.js core rls"
        has e5 && { echo "e5-e4 e4-throughput.js e5 rls"; echo "e5-e4 e4-throughput.js e5 schema"; }
    fi
    return 0
}

# Spare student profiles to seed per school: every enrolment request consumes one, so size the
# pool for all runs planned at this scale (estimated from virtual-user seconds, +50% margin).
spare_profiles_for() {
    local scale=$1 model=$2 total=0
    while read -r experiment _ mix m; do
        [[ $m == "$model" ]] || continue
        local vu_seconds weight
        if [[ $experiment == *e3 ]]; then vu_seconds=11250; else vu_seconds=109200; fi
        [[ $QUICK -eq 1 ]] && vu_seconds=400
        if [[ $mix == core ]]; then weight=2; else weight=3; fi
        total=$(( total + RUNS * vu_seconds * weight / 100 ))
    done < <(plan_for_scale "$scale")
    echo $(( (total * 3 / 2) / scale + 10 ))
}

prepare_database() {
    local model=$1 service database
    service=$(service_for "$model"); database=$(database_for "$model")
    "${COMPOSE[@]}" exec -T pgsql sh -c 'psql -U "$POSTGRES_USER" -d postgres -q -f -' < database/pgsql/create-research-databases.sql >/dev/null
    activate "$model"
    "${COMPOSE[@]}" exec -T "$service" php artisan migrate --force --no-interaction >>"$LOG" 2>&1
    if [[ "$(psql_in "$database" 'select count(*) from modules')" == "0" ]]; then
        "${COMPOSE[@]}" exec -T "$service" php artisan db:seed --force --no-interaction >>"$LOG" 2>&1
    fi
}

snapshot_for() { echo "$(database_for "$1")_s$2$([[ $QUICK -eq 1 ]] && echo q)"; }
snapshot_manifest() { echo "storage/app/private/research/snapshots/$(snapshot_for "$1" "$2").json"; }
snapshot_exists() { [[ "$(psql_in postgres "select count(*) from pg_database where datname = '$(snapshot_for "$1" "$2")'")" == "1" && -f "$(snapshot_manifest "$1" "$2")" ]]; }

# Stop every container connected to the model's database (CREATE DATABASE … TEMPLATE needs none).
stop_model() {
    if [[ $1 == rls ]]; then
        "${COMPOSE[@]}" stop laravel.test queue >/dev/null 2>&1 || true
    else
        "${COMPOSE[@]}" stop laravel.schema >/dev/null 2>&1 || true
    fi
}

seed_scale() {
    local scale=$1 model=$2 service spare database snapshot
    service=$(service_for "$model"); spare=$(spare_profiles_for "$scale" "$model")
    database=$(database_for "$model"); snapshot=$(snapshot_for "$model" "$scale")
    [[ $spare -le 10 ]] && spare=0

    if [[ $RESEED -eq 0 ]] && snapshot_exists "$model" "$scale"; then
        log "reuse snapshot $snapshot"
        cp "$(snapshot_manifest "$model" "$scale")" "$OUT/manifest-$model-s$scale.json"
        return
    fi

    # Seed into a new, empty database rather than deleting a previous dataset: deleting tens of
    # thousands of generated users is very slow (several foreign keys to users are unindexed),
    # and a new database has no dead rows or bloat left over from earlier data.
    log "rebuild $database for $scale school(s)"
    psql_in postgres "DROP DATABASE IF EXISTS $database WITH (FORCE)" >/dev/null
    prepare_database "$model"
    log "seed $model: $scale school(s), $PUPILS pupils each, $spare spare profiles each"
    "${COMPOSE[@]}" exec -T "$service" php artisan research:seed --no-interaction --tokens \
        --schools="$scale" --pupils="$PUPILS" --teachers="$TEACHERS" --parents="$PARENTS" \
        --classes="$CLASSES" --subjects="$SUBJECTS" --days="$DAYS" --spare-profiles="$spare" \
        --prefix="$PREFIX" --seed="$RANDOM_SEED" >>"$LOG" 2>&1
    psql_in "$database" 'VACUUM ANALYZE' >/dev/null

    log "save snapshot $snapshot"
    stop_model "$model"
    psql_in postgres "DROP DATABASE IF EXISTS $snapshot WITH (FORCE)" >/dev/null
    psql_in postgres "CREATE DATABASE $snapshot TEMPLATE $database STRATEGY FILE_COPY" >/dev/null
    mkdir -p "$(dirname "$(snapshot_manifest "$model" "$scale")")"
    cp "storage/app/private/research/$(manifest_for "$model")" "$(snapshot_manifest "$model" "$scale")"
    cp "storage/app/private/research/$(manifest_for "$model")" "$OUT/manifest-$model-s$scale.json"
}

# Put the scale point's dataset back exactly as seeded, then start fresh Octane workers.
restore_snapshot() {
    local model=$1 scale=$2 database snapshot
    database=$(database_for "$model"); snapshot=$(snapshot_for "$model" "$scale")
    stop_model "$model"
    psql_in postgres "DROP DATABASE IF EXISTS $database WITH (FORCE)" >/dev/null
    psql_in postgres "CREATE DATABASE $database TEMPLATE $snapshot STRATEGY FILE_COPY" >/dev/null
    cp --remove-destination "$(snapshot_manifest "$model" "$scale")" "storage/app/private/research/$(manifest_for "$model")"
}

# ── Power guard (Windows laptop under WSL) ─────────────────────────────────────
# On battery, Windows lowers the CPU clock to well under half its base speed, which invalidates a
# load measurement. Before and after every run the runner asks Windows for the power source:
# it waits while on battery, and a run that ends on battery is set aside and repeated.
# Prints "<BatteryStatus> <% processor performance>"; BatteryStatus 2 = on mains (AC).
power_state() {
    command -v powershell.exe >/dev/null 2>&1 || { echo "2 n/a"; return; }
    timeout 60 powershell.exe -NoProfile -Command "\$b = Get-CimInstance Win32_Battery; \$p = (Get-Counter '\Processor Information(_Total)\% Processor Performance' -SampleInterval 1 -MaxSamples 1).CounterSamples[0].CookedValue; if (\$b) { \$s = \$b.BatteryStatus } else { \$s = 2 }; '{0} {1:N0}' -f \$s, \$p" 2>/dev/null | tr -d '\r' || echo "2 n/a"
}

wait_for_mains() {
    local state
    while true; do
        state=$(power_state)
        [[ ${state%% *} == 2 ]] && { echo "$state"; return; }
        log "on battery (status ${state%% *}, cpu performance ${state##* }%): waiting for mains power"
        sleep 60
    done
}

run_k6() {
    local experiment=$1 script=$2 mix=$3 model=$4 scale=$5 run=$6 service offset result
    service=$(service_for "$model")
    offset=0   # every run starts from the snapshot, so all spare profiles are available again
    local before after
    before=$(wait_for_mains)
    restore_snapshot "$model" "$scale"
    activate "$model"
    log "run $experiment $model/$mix scale=$scale run=$run (profile offset $offset, power before: status ${before%% *}, cpu ${before##* }%)"

    "${COMPOSE[@]}" run --rm -T k6 run --quiet "scripts/$script" \
        -e EXPERIMENT="$experiment" -e MODEL="$model" -e MIX="$mix" -e SCALE="$scale" -e RUN="$run" \
        -e TARGET_URL="http://$service:8000" -e MANIFEST="/datasets/$(manifest_for "$model")" \
        -e OUT_DIR="/k6/results/$CAMPAIGN" -e PROFILE_OFFSET="$offset" "${K6_TIMING[@]}" 2>&1 | tee -a "$LOG" | tail -1

    result="$OUT/${experiment}_${model}_${mix}_s${scale}_r${run}.json"
    after=$(power_state)
    log "power after run: status ${after%% *}, cpu ${after##* }%"
    if [[ ${after%% *} != 2 ]]; then
        mkdir -p "$OUT/discarded"
        mv "$OUT/${experiment}_${model}_${mix}_s${scale}_r${run}".* "$OUT/discarded/" 2>/dev/null || true
        log "WARNING: run ended on battery; set aside in discarded/ and repeated"
        run_k6 "$@"
        return
    fi
    python3 - "$result" <<'PY'
import json, sys
data = json.load(open(sys.argv[1]))
if data["enrolment"]["skipped_for_lack_of_profiles"]:
    print(f"WARNING: {data['enrolment']['skipped_for_lack_of_profiles']} enrolments skipped (spare profiles exhausted)")
PY
}

record_environment() {
    {
        echo "campaign: $CAMPAIGN"
        echo "started: $(date -Iseconds)"
        echo "git_commit: $(git rev-parse HEAD) $(git diff --quiet && echo clean || echo dirty)"
        echo "experiments: $EXPERIMENTS  phase: $PHASE  scales: $SCALES  e4_scale: $E4_SCALE  runs: $RUNS_FROM-$RUNS  quick: $QUICK"
        echo "dataset_per_school: pupils=$PUPILS teachers=$TEACHERS parents=$PARENTS classes=$CLASSES subjects=$SUBJECTS days=$DAYS seed=$RANDOM_SEED"
        echo "host_cpus: $(nproc)  host_memory: $(free -h | awk '/Mem:/ {print $2}')"
        echo "docker: $(docker info --format '{{.ServerVersion}}, {{.NCPU}} CPUs, {{.MemTotal}} bytes')"
        echo "k6: $("${COMPOSE[@]}" run --rm -T k6 version 2>/dev/null | head -1)"
        echo "postgres: $(psql_in postgres 'show server_version')"
        local web
        web=$(for s in laravel.test laravel.schema; do "${COMPOSE[@]}" exec -T "$s" true >/dev/null 2>&1 && echo "$s" && break; done)
        echo "php: $("${COMPOSE[@]}" exec -T "$web" php -r 'echo PHP_VERSION;' 2>/dev/null)"
        echo "frankenphp: $("${COMPOSE[@]}" exec -T "$web" ./frankenphp version 2>/dev/null)"
        echo "octane_workers: ${EXPERIMENT_OCTANE_WORKERS:-8}  max_requests: ${EXPERIMENT_OCTANE_MAX_REQUESTS:-500}"
    } > "$OUT/environment-$(date +%Y%m%d-%H%M%S).txt"
}

combine_results() {
    python3 - "$OUT" <<'PY'
import csv, glob, os, sys
out = sys.argv[1]
files = sorted(f for f in glob.glob(os.path.join(out, "*_r*.csv")))
rows, header = [], None
for f in files:
    with open(f) as handle:
        reader = csv.reader(handle)
        header = next(reader)
        rows.extend(reader)
if header:
    with open(os.path.join(out, "results.csv"), "w", newline="") as handle:
        writer = csv.writer(handle)
        writer.writerow(header)
        writer.writerows(rows)
print(f"{len(files)} run(s), {len(rows)} row(s) -> {os.path.join(out, 'results.csv')}")
PY
}

# ── Campaign ─────────────────────────────────────────────────────────────────────
log "campaign $CAMPAIGN: experiments=$EXPERIMENTS phase=$PHASE scales=$SCALES e4_scale=$E4_SCALE runs=$RUNS_FROM-$RUNS"
log "starting the experiment profile (laravel.test/queue -> tutorsark_rls, laravel.schema -> tutorsark_schema)"
"${COMPOSE[@]}" stop reverb scheduler >/dev/null 2>&1 || true

for model in "${MODELS[@]}"; do prepare_database "$model"; done
record_environment

SCALE_LIST=""
[[ $PHASE != throughput ]] && SCALE_LIST="$SCALES"
[[ $PHASE != latency ]] && SCALE_LIST="$SCALE_LIST,$E4_SCALE"
ALL_SCALES=$(echo "$SCALE_LIST" | tr ',' '\n' | grep -v '^$' | sort -n | uniq | tr '\n' ' ')
for scale in $ALL_SCALES; do
    mapfile -t PLAN < <(plan_for_scale "$scale")
    [[ ${#PLAN[@]} -eq 0 ]] && continue

    for model in "${MODELS[@]}"; do
        printf '%s\n' "${PLAN[@]}" | grep -q " $model\$" && seed_scale "$scale" "$model"
    done

    # Repetition-major order: every configuration once, then again, so slow drift in the
    # machine's state affects all configurations (and both models) alike.
    for run in $(seq "$RUNS_FROM" "$RUNS"); do
        for entry in "${PLAN[@]}"; do
            read -r experiment script mix model <<<"$entry"
            run_k6 "$experiment" "$script" "$mix" "$model" "$scale" "$run"
        done
    done
done

combine_results | tee -a "$LOG"
log "campaign $CAMPAIGN finished"

if [[ $RESTORE -eq 1 ]]; then
    log "restoring the development stack"
    docker compose up -d >/dev/null 2>&1
fi
