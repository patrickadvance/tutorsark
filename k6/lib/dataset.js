// The research:seed manifest, shared read-only by all virtual users (parsed once).

import { SharedArray } from 'k6/data';
import { config } from './config.js';

export const schools = new SharedArray('schools', () => JSON.parse(open(config.manifest)).schools);

const meta = new SharedArray('meta', () => {
    const manifest = JSON.parse(open(config.manifest));

    return [{
        password: manifest.password,
        isolation: manifest.isolation || 'rls',
        options: manifest.options || {},
        generatedAt: manifest.generated_at,
    }];
});

export const dataset = meta[0];

/**
 * Fail fast when the manifest cannot drive the requested run.
 */
export function assertDatasetFits() {
    if (schools.length === 0) {
        throw new Error(`No schools in ${config.manifest}`);
    }

    if (dataset.isolation !== config.model) {
        throw new Error(`Manifest isolation "${dataset.isolation}" does not match MODEL "${config.model}"`);
    }

    if (!schools[0].accounts['school-admin'] || !schools[0].accounts['school-admin'].token) {
        throw new Error('Manifest has no API tokens: run research:seed with --tokens');
    }
}
