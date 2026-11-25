// Load plans: one continuous ramping-vus scenario per run, plus a timeline that tags every
// iteration with its phase (warmup | transition | measure | cooldown) and, for E4, the
// concurrency level ("stage"). Only `phase:measure` traffic is analysed.

import exec from 'k6/execution';
import { config } from './config.js';

function parseSeconds(value) {
    return Number(String(value).replace(/s$/, ''));
}

/**
 * E3: constant concurrency; warm-up, measurement window, then ramp down to zero.
 */
export function e3Plan() {
    const { vus } = config.e3;
    const warmup = parseSeconds(config.e3.warmup);
    const duration = parseSeconds(config.e3.duration);
    const cooldown = parseSeconds(config.e3.cooldown);

    return {
        stages: [
            { duration: `${warmup}s`, target: vus },
            { duration: `${duration}s`, target: vus },
            { duration: `${cooldown}s`, target: 0 },
        ],
        startVUs: vus,
        maxVUs: vus,
        windows: [
            { from: 0, to: warmup, phase: 'warmup' },
            { from: warmup, to: warmup + duration, phase: 'measure', stage: String(vus), seconds: duration },
            { from: warmup + duration, to: Infinity, phase: 'cooldown' },
        ],
    };
}

/**
 * E4: stepped ramp. Each level: a short transition to the new concurrency (not measured),
 * then a plateau whose throughput, latency and error rate are measured.
 */
export function e4Plan() {
    const { stages: levels, stageDuration, warmup, cooldown } = config.e4;
    const transition = 5;
    const stages = [{ duration: `${warmup}s`, target: levels[0] }];
    const windows = [{ from: 0, to: warmup, phase: 'warmup' }];
    let at = warmup;

    for (const level of levels) {
        stages.push({ duration: `${transition}s`, target: level });
        windows.push({ from: at, to: at + transition, phase: 'transition' });
        at += transition;

        stages.push({ duration: `${stageDuration}s`, target: level });
        windows.push({ from: at, to: at + stageDuration, phase: 'measure', stage: String(level), seconds: stageDuration });
        at += stageDuration;
    }

    stages.push({ duration: `${cooldown}s`, target: 0 });
    windows.push({ from: at, to: Infinity, phase: 'cooldown' });

    return { stages, startVUs: levels[0], maxVUs: Math.max(...levels), windows };
}

/**
 * Tag this VU's next requests with the phase (and stage) of the current moment of the scenario.
 */
export function tagCurrentPhase(plan) {
    const elapsed = (Date.now() - exec.scenario.startTime) / 1000;
    const window = plan.windows.find((w) => elapsed >= w.from && elapsed < w.to) || plan.windows[plan.windows.length - 1];

    exec.vu.tags.phase = window.phase;
    exec.vu.tags.stage = window.stage || 'none';
}

export function measureWindows(plan) {
    return plan.windows.filter((w) => w.phase === 'measure');
}

export function scenarioFor(plan) {
    return {
        executor: 'ramping-vus',
        startVUs: plan.startVUs,
        stages: plan.stages,
        gracefulRampDown: '5s',
        gracefulStop: '5s',
    };
}
