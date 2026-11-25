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
#                              [--runs 5] [--campaign NAME] [--no-seed] [--no-restore] [--quick]
set -euo pipefail

cd "$(dirname "$0")/.."

EXPERIMENTS="e3,e4,e5"
SCALES="1,10,50,100"
E4_SCALE=100
RUNS=5
CAMPAIGN="$(date +%Y%m%d-%H%M%S)"
SEED_DATA=1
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
        --no-seed) SEED_DATA=0; shift ;;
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
    if [[ ",$SCALES," == *",$scale,"* ]]; then
        has e3 && echo "e3 e3-latency.js core rls"
        has e5 && { echo "e5-e3 e3-latency.js e5 rls"; echo "e5-e3 e3-latency.js e5 schema"; }
    fi
    if [[ $scale == "$E4_SCALE" ]]; then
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

seed_scale() {
    local scale=$1 model=$2 service spare
    service=$(service_for "$model"); spare=$(spare_profiles_for "$scale" "$model")
    [[ $spare -le 10 ]] && spare=0
    activate "$model"
    log "seed $model: $scale school(s), $PUPILS pupils each, $spare spare profiles each"
    "${COMPOSE[@]}" exec -T "$service" php artisan research:seed --no-interaction --fresh --tokens \
        --schools="$scale" --pupils="$PUPILS" --teachers="$TEACHERS" --parents="$PARENTS" \
        --classes="$CLASSES" --subjects="$SUBJECTS" --days="$DAYS" --spare-profiles="$spare" \
        --prefix="$PREFIX" --seed="$RANDOM_SEED" >>"$LOG" 2>&1
    psql_in "$(database_for "$model")" 'VACUUM ANALYZE' >/dev/null
    cp "storage/app/private/research/$(manifest_for "$model")" "$OUT/manifest-$model-s$scale.json"
    echo 0 > "$OUT/.offset-$model-s$scale"
}

run_k6() {
    local experiment=$1 script=$2 mix=$3 model=$4 scale=$5 run=$6 service offset result
    service=$(service_for "$model")
    offset=$(cat "$OUT/.offset-$model-s$scale")
    activate "$model"
    log "run $experiment $model/$mix scale=$scale run=$run (profile offset $offset)"

    "${COMPOSE[@]}" run --rm -T k6 run --quiet "scripts/$script" \
        -e EXPERIMENT="$experiment" -e MODEL="$model" -e MIX="$mix" -e SCALE="$scale" -e RUN="$run" \
        -e TARGET_URL="http://$service:8000" -e MANIFEST="/datasets/$(manifest_for "$model")" \
        -e OUT_DIR="/k6/results/$CAMPAIGN" -e PROFILE_OFFSET="$offset" "${K6_TIMING[@]}" 2>&1 | tee -a "$LOG" | tail -1

    result="$OUT/${experiment}_${model}_${mix}_s${scale}_r${run}.json"
    python3 - "$result" "$OUT/.offset-$model-s$scale" <<'PY'
import json, sys
result, offset_file = sys.argv[1], sys.argv[2]
data = json.load(open(result))
used = data["enrolment"]["profiles_used_per_school"]
offset = int(open(offset_file).read().strip() or 0)
open(offset_file, "w").write(str(offset + used))
if data["enrolment"]["skipped_for_lack_of_profiles"]:
    print(f"WARNING: {data['enrolment']['skipped_for_lack_of_profiles']} enrolments skipped (spare profiles exhausted)")
PY
}

record_environment() {
    {
        echo "campaign: $CAMPAIGN"
        echo "started: $(date -Iseconds)"
        echo "git_commit: $(git rev-parse HEAD) $(git diff --quiet && echo clean || echo dirty)"
        echo "experiments: $EXPERIMENTS  scales: $SCALES  e4_scale: $E4_SCALE  runs: $RUNS  quick: $QUICK"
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
    } > "$OUT/environment.txt"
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
log "campaign $CAMPAIGN: experiments=$EXPERIMENTS scales=$SCALES e4_scale=$E4_SCALE runs=$RUNS"
log "starting the experiment profile (laravel.test/queue -> tutorsark_rls, laravel.schema -> tutorsark_schema)"
"${COMPOSE[@]}" stop reverb scheduler >/dev/null 2>&1 || true

for model in "${MODELS[@]}"; do prepare_database "$model"; done
record_environment

ALL_SCALES=$(echo "$SCALES,$E4_SCALE" | tr ',' '\n' | sort -n | uniq | tr '\n' ' ')
for scale in $ALL_SCALES; do
    mapfile -t PLAN < <(plan_for_scale "$scale")
    [[ ${#PLAN[@]} -eq 0 ]] && continue

    if [[ $SEED_DATA -eq 1 ]]; then
        for model in "${MODELS[@]}"; do
            printf '%s\n' "${PLAN[@]}" | grep -q " $model\$" && seed_scale "$scale" "$model"
        done
    fi

    # Repetition-major order: every configuration once, then again, so slow drift in the
    # machine's state affects all configurations (and both models) alike.
    for run in $(seq 1 "$RUNS"); do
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
