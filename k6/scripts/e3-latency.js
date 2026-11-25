// E3 – Performance/latency: p50, p95 and p99 response time per core operation under a
// constant concurrent load, at one dataset scale point (1, 10, 50 or 100 schools).
// E5 runs the same script with MIX=e5 against both isolation models.
//
//   docker compose run --rm k6 run scripts/e3-latency.js -e MANIFEST=/datasets/dataset-research.json ...
// (k6/run-experiments.sh passes every option; see k6/README.md.)

import { assertDatasetFits } from '../lib/dataset.js';
import { e3Plan, scenarioFor, tagCurrentPhase } from '../lib/plan.js';
import { summarize, thresholdsFor, TREND_STATS } from '../lib/summary.js';
import { iteration } from '../lib/workload.js';

const plan = e3Plan();

export const options = {
    scenarios: { e3: scenarioFor(plan) },
    thresholds: thresholdsFor(plan),
    summaryTrendStats: TREND_STATS,
    discardResponseBodies: true,
    noConnectionReuse: false,
    setupTimeout: '60s',
};

export function setup() {
    assertDatasetFits();
}

export default function () {
    tagCurrentPhase(plan);
    iteration();
}

export function handleSummary(data) {
    return summarize(data, plan);
}
