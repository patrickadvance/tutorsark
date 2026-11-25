// Run settings, all overridable with `-e NAME=value` (the runner passes them explicitly).

function number(name, fallback) {
    const value = __ENV[name];
    return value === undefined || value === '' ? fallback : Number(value);
}

function seconds(name, fallback) {
    return `${number(name, fallback)}s`;
}

export const config = {
    // What is measured
    experiment: __ENV.EXPERIMENT || 'adhoc', // e3 | e4 | e5-e3 | e5-e4
    model: __ENV.MODEL || 'rls', // rls | schema (isolation model of the target)
    mix: __ENV.MIX || 'core', // core (E3/E4) | e5 (comparator endpoints only)
    scale: number('SCALE', 0), // schools in the dataset
    run: number('RUN', 1), // repetition number (1..5)

    // Where
    targetUrl: __ENV.TARGET_URL || 'http://laravel.test:8000',
    manifest: __ENV.MANIFEST || '/datasets/dataset-research.json',
    outDir: __ENV.OUT_DIR || '/k6/results/adhoc',

    // Spare student profiles already consumed per school by earlier runs on this dataset.
    profileOffset: number('PROFILE_OFFSET', 0),

    // Think time between a virtual user's requests (uniform, seconds).
    thinkMin: number('THINK_MIN', 0.5),
    thinkMax: number('THINK_MAX', 1.5),

    // E3: steady load
    e3: {
        vus: number('E3_VUS', 50),
        warmup: seconds('E3_WARMUP', 30),
        duration: seconds('E3_DURATION', 180),
        cooldown: seconds('E3_COOLDOWN', 30),
    },

    // E4: stepped ramp of concurrent users, one plateau per level
    e4: {
        stages: (__ENV.E4_STAGES || '10,50,100,200,300,400,500').split(',').map(Number),
        stageDuration: number('E4_STAGE_DURATION', 60),
        warmup: number('E4_WARMUP', 30),
        cooldown: number('E4_COOLDOWN', 30),
    },
};
