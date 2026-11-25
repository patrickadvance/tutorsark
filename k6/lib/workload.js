// Endpoints, request mixes and per-iteration request selection for E3–E5.
//
// One iteration = one logical operation (one request, or login followed by logout) plus
// think time. Every request is tagged with `endpoint`, so per-endpoint latency percentiles
// and error rates come out of the summary (lib/summary.js).

import http from 'k6/http';
import exec from 'k6/execution';
import { sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';
import { config } from './config.js';
import { dataset, schools } from './dataset.js';

// 200/201/204 are the only successful outcomes; anything else (401, 403, 404, 409, 422,
// 429, 5xx, timeouts) counts in http_req_failed, the error rate.
http.setResponseCallback(http.expectedStatuses(200, 201, 204));

export const enrolSkipped = new Counter('enrol_skipped');
export const enrolSequence = new Trend('enrol_sequence');

// ── Request mixes (weights out of 100) ──────────────────────────────────────

// E3/E4: the five core modules of the proposal; reads 82%, writes 18% (incl. login/logout).
const CORE = [
    ['me', 8],
    ['classes.index', 6],
    ['pupils.index', 12],
    ['pupils.show', 10],
    ['pupils.store', 2],
    ['attendance.index', 10],
    ['attendance.store', 6],
    ['scores.index', 10],
    ['scores.update', 6],
    ['invoices.index', 12],
    ['announcements.index', 12],
    ['announcements.store', 2],
    ['auth.token', 4],
];

// E5: the comparator's endpoints only (authentication, enrolment, grading); reads 82%.
const E5 = [
    ['me', 15],
    ['classes.index', 10],
    ['pupils.index', 22],
    ['pupils.show', 20],
    ['pupils.store', 3],
    ['scores.index', 15],
    ['scores.update', 12],
    ['auth.token', 3],
];

export const MIXES = { core: CORE, e5: E5 };

/** Every endpoint tag a mix can produce (auth.token issues two requests). */
export function endpointTags(mix) {
    return MIXES[mix].flatMap(([name]) => (name === 'auth.token' ? ['auth.token.store', 'auth.token.destroy'] : [name]));
}

function slots(mix) {
    const table = [];
    for (const [name, weight] of MIXES[mix]) {
        for (let i = 0; i < weight; i++) table.push(name);
    }
    if (table.length !== 100) throw new Error(`Mix ${mix} weights add up to ${table.length}, expected 100`);
    return table;
}

const SLOTS = slots(config.mix);

// ── Helpers ─────────────────────────────────────────────────────────────────

function pick(list) {
    return list[Math.floor(Math.random() * list.length)];
}

function sample(list, count) {
    const copy = list.slice();
    const out = [];
    while (copy.length > 0 && out.length < count) {
        out.push(copy.splice(Math.floor(Math.random() * copy.length), 1)[0]);
    }
    return out;
}

function today() {
    return new Date().toISOString().slice(0, 10);
}

function params(school, role, endpoint, token) {
    return {
        headers: {
            Host: school.domain,
            Accept: 'application/json',
            'Content-Type': 'application/json',
            Authorization: `Bearer ${token || school.accounts[role].token}`,
        },
        tags: { endpoint, name: endpoint },
    };
}

function url(path) {
    return `${config.targetUrl}/api/v1/${path}`;
}

function scoresPath(school, cls) {
    return `classes/${cls.uuid}/subjects/${pick(school.subjects)}/terms/${school.term_uuid}/scores`;
}

// ── Enrolment profile allocation ────────────────────────────────────────────
//
// A spare student profile can be enrolled only once, so every enrolment needs a profile no
// earlier request (in this run or an earlier one on the same dataset) has used. The c-th
// enrolment of a virtual user gets the global sequence g = c * vusInitialized + (vu - 1);
// g selects the school (g % schools) and the profile within it (offset + floor(g / schools)).
// The summary reports how many profiles per school were consumed, so the runner can advance
// PROFILE_OFFSET for the next run.

let enrolmentsByThisVu = 0;

function nextEnrolment() {
    const sequence = enrolmentsByThisVu * exec.instance.vusInitialized + (exec.vu.idInTest - 1);
    enrolmentsByThisVu++;

    const school = schools[sequence % schools.length];
    const index = config.profileOffset + Math.floor(sequence / schools.length);

    enrolSequence.add(sequence);

    return index < school.spare_profiles.length ? { school, profile: school.spare_profiles[index] } : null;
}

// ── Endpoints ───────────────────────────────────────────────────────────────

const ENDPOINTS = {
    me(school) {
        const role = pick(['school-admin', 'teacher', 'parent', 'pupil']);
        http.get(url('me'), params(school, role, 'me'));
    },

    'classes.index'(school) {
        http.get(url('classes'), params(school, 'school-admin', 'classes.index'));
    },

    'pupils.index'(school, cls) {
        http.get(url(`pupils?class=${cls.uuid}&per_page=25`), params(school, 'teacher', 'pupils.index'));
    },

    'pupils.show'(school, cls) {
        http.get(url(`pupils/${pick(cls.pupil_uuids)}`), params(school, 'teacher', 'pupils.show'));
    },

    'pupils.store'(_school, _cls) {
        const enrolment = nextEnrolment();

        if (enrolment === null) {
            // Out of spare profiles: count it and keep the load level with a comparable read.
            enrolSkipped.add(1);
            const cls = pick(_school.classes);
            return ENDPOINTS['pupils.index'](_school, cls);
        }

        const cls = pick(enrolment.school.classes);
        http.post(
            url('pupils'),
            JSON.stringify({ class: cls.uuid, student_profile: enrolment.profile }),
            params(enrolment.school, 'school-admin', 'pupils.store'),
        );
    },

    'attendance.index'(school, cls) {
        http.get(url(`classes/${cls.uuid}/attendance?date=${today()}`), params(school, 'teacher', 'attendance.index'));
    },

    'attendance.store'(school, cls) {
        const records = sample(cls.pupil_ids, 5).map((id) => ({
            pupil_id: id,
            status: Math.random() < 0.9 ? 'present' : 'absent',
        }));

        http.post(
            url(`classes/${cls.uuid}/attendance`),
            JSON.stringify({ date: today(), records }),
            params(school, 'teacher', 'attendance.store'),
        );
    },

    'scores.index'(school, cls) {
        http.get(url(scoresPath(school, cls)), params(school, 'teacher', 'scores.index'));
    },

    'scores.update'(school, cls) {
        const scoreType = cls.score_types[0];
        const scores = sample(cls.pupil_ids, 5).map((id) => ({
            pupil_id: id,
            score_type_id: scoreType.id,
            score: Math.floor(Math.random() * (scoreType.max + 1)),
        }));

        http.put(url(scoresPath(school, cls)), JSON.stringify({ scores }), params(school, 'teacher', 'scores.update'));
    },

    'invoices.index'(school) {
        http.get(url('invoices'), params(school, 'parent', 'invoices.index'));
    },

    'announcements.index'(school) {
        http.get(url('announcements'), params(school, 'parent', 'announcements.index'));
    },

    'announcements.store'(school) {
        http.post(
            url('announcements'),
            JSON.stringify({
                title: 'Staff briefing',
                body: 'Load-test announcement for the research experiments.',
                type: 'info',
                target_audience: ['staff'],
                send_email: false,
            }),
            params(school, 'school-admin', 'announcements.store'),
        );
    },

    'auth.token'(school) {
        const login = http.post(
            url('auth/token'),
            JSON.stringify({
                email: school.accounts['school-admin'].email,
                password: dataset.password,
                device_name: 'k6',
            }),
            // Bodies are discarded by default; this one carries the new token.
            Object.assign(params(school, 'school-admin', 'auth.token.store'), { responseType: 'text' }),
        );

        if (login.status === 201) {
            http.del(url('auth/token'), null, params(school, 'school-admin', 'auth.token.destroy', login.json('access_token')));
        }
    },
};

/**
 * One iteration: pick the operation for this slot, run it against a school, then think.
 */
export function iteration() {
    const iterationOfVu = exec.vu.iterationInInstance;
    const vu = exec.vu.idInTest;

    // 37 is coprime with 100, so each VU walks all 100 slots in every 100 iterations: the mix
    // is exact per VU, and VUs start at different offsets.
    const operation = SLOTS[(iterationOfVu * 37 + vu * 11) % 100];
    const school = schools[(iterationOfVu + vu) % schools.length];

    ENDPOINTS[operation](school, pick(school.classes));

    sleep(config.thinkMin + Math.random() * (config.thinkMax - config.thinkMin));
}
