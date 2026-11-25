// E4 – Scalability/throughput: ramp concurrent users 10 → 500 in plateaus and record
// throughput (requests/s), latency and error rate at every level, at the largest scale point.
// E5 runs the same script with MIX=e5 against both isolation models.
//
// (k6/run-experiments.sh passes every option; see k6/README.md.)

import { assertDatasetFits } from '../lib/dataset.js';
import { e4Plan, scenarioFor, tagCurrentPhase } from '../lib/plan.js';
import { summarize, thresholdsFor, TREND_STATS } from '../lib/summary.js';
import { iteration } from '../lib/workload.js';

const plan = e4Plan();

export const options = {
    scenarios: { e4: scenarioFor(plan) },
    thresholds: thresholdsFor(plan),
    summaryTrendStats: TREND_STATS,
    discardResponseBodies: true,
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
