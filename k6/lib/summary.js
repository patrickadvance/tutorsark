// Results export: one JSON document and one CSV file per run, measurement phase only.
//
// k6 only keeps per-tag statistics for sub-metrics named in `thresholds`, so every
// endpoint / stage gets a no-op threshold (thresholdsFor) and handleSummary reads them back.

import { config } from './config.js';
import { dataset, schools } from './dataset.js';
import { endpointTags } from './workload.js';
import { measureWindows } from './plan.js';

export const TREND_STATS = ['count', 'avg', 'min', 'med', 'max', 'p(50)', 'p(90)', 'p(95)', 'p(99)'];

function selectors(plan) {
    const list = [{ scope: 'overall', name: 'all', tags: 'phase:measure' }];

    for (const endpoint of endpointTags(config.mix)) {
        list.push({ scope: 'endpoint', name: endpoint, tags: `phase:measure,endpoint:${endpoint}` });
    }

    const windows = measureWindows(plan);
    if (windows.length > 1) {
        for (const window of windows) {
            list.push({ scope: 'stage', name: window.stage, tags: `phase:measure,stage:${window.stage}`, seconds: window.seconds });
        }
    }

    return list;
}

export function thresholdsFor(plan) {
    const thresholds = { checks: ['rate>=0'] };

    for (const { tags } of selectors(plan)) {
        thresholds[`http_req_duration{${tags}}`] = ['max>=0'];
        thresholds[`http_req_failed{${tags}}`] = ['rate>=0'];
        thresholds[`http_reqs{${tags}}`] = ['count>=0'];
    }

    return thresholds;
}

function round(value, digits = 2) {
    return value === undefined || value === null || Number.isNaN(value) ? null : Number(value.toFixed(digits));
}

function row(data, selector, measureSeconds) {
    const duration = (data.metrics[`http_req_duration{${selector.tags}}`] || {}).values || {};
    const failed = (data.metrics[`http_req_failed{${selector.tags}}`] || {}).values || {};
    const requests = ((data.metrics[`http_reqs{${selector.tags}}`] || {}).values || {}).count || 0;
    const seconds = selector.seconds || measureSeconds;

    return {
        scope: selector.scope,
        name: selector.name,
        requests,
        throughput_rps: round(requests / seconds, 3),
        error_rate: round(failed.rate || 0, 5),
        failed_requests: failed.passes || 0,
        avg_ms: round(duration.avg),
        p50_ms: round(duration['p(50)']),
        p90_ms: round(duration['p(90)']),
        p95_ms: round(duration['p(95)']),
        p99_ms: round(duration['p(99)']),
        max_ms: round(duration.max),
    };
}

const CSV_COLUMNS = ['experiment', 'model', 'mix', 'scale', 'run', 'scope', 'name', 'requests', 'throughput_rps', 'error_rate',
    'failed_requests', 'avg_ms', 'p50_ms', 'p90_ms', 'p95_ms', 'p99_ms', 'max_ms'];

export function summarize(data, plan) {
    const measureSeconds = measureWindows(plan).reduce((total, window) => total + window.seconds, 0);
    const rows = selectors(plan).map((selector) => row(data, selector, measureSeconds));
    const sequence = (data.metrics.enrol_sequence || {}).values || {};

    const result = {
        experiment: config.experiment,
        model: config.model,
        mix: config.mix,
        scale: config.scale || schools.length,
        run: config.run,
        finished_at: new Date().toISOString(),
        target: config.targetUrl,
        dataset: { manifest: config.manifest, generated_at: dataset.generatedAt, options: dataset.options },
        load: {
            plan: plan.stages,
            measure_windows: measureWindows(plan),
            think_time_s: [config.thinkMin, config.thinkMax],
            max_vus: plan.maxVUs,
        },
        enrolment: {
            profile_offset: config.profileOffset,
            // Spare profiles consumed per school by this run (upper bound); the next run on the
            // same dataset starts at profile_offset + this.
            profiles_used_per_school: sequence.max === undefined ? 0 : Math.floor(sequence.max / schools.length) + 1,
            skipped_for_lack_of_profiles: ((data.metrics.enrol_skipped || {}).values || {}).count || 0,
        },
        results: rows,
    };

    const base = `${config.outDir}/${config.experiment}_${config.model}_${config.mix}_s${result.scale}_r${config.run}`;
    const csv = [CSV_COLUMNS.join(',')]
        .concat(rows.map((r) => CSV_COLUMNS.map((column) => (column in r ? r[column] : result[column])).join(',')))
        .join('\n') + '\n';

    const overall = rows[0];
    const line = `${config.experiment} ${config.model}/${config.mix} scale=${result.scale} run=${config.run}: `
        + `${overall.requests} req, ${overall.throughput_rps} req/s, p50=${overall.p50_ms} p95=${overall.p95_ms} `
        + `p99=${overall.p99_ms} ms, errors=${(overall.error_rate * 100).toFixed(2)}%\n`;

    return {
        [`${base}.json`]: JSON.stringify(result, null, 2),
        [`${base}.csv`]: csv,
        stdout: line,
    };
}
