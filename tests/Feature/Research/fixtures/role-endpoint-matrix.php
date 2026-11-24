<?php

/**
 * Expected RBAC decisions for experiment E2 — the role × endpoint matrix derived from
 * the proposal's role model (NIST RBAC: Super-Admin, School Admin, Head Teacher,
 * Teacher, Parent, Pupil). true = the request must be allowed, false = it must be refused.
 *
 * This file states INTENT and is maintained independently of the permission sets in
 * app/Support/RolePermissions, so the experiment measures the implementation against the
 * design rather than against itself.
 *
 * Extra subjects:
 *   outsider          a school admin of ANOTHER school using their own valid token
 *   platform-admin    a platform super-admin who is not a member of the school
 *   anonymous         no credentials
 *
 * Resource-level cases:
 *   invoices.show.own      the caller's own invoice (pupil) / their child's (parent) /
 *                          an arbitrary invoice (staff)
 *   invoices.show.foreign  an invoice belonging to an unrelated pupil
 */
$allow = fn (array $roles) => array_fill_keys($roles, true);

$roles = ['school-admin', 'head-teacher', 'teacher', 'parent', 'pupil', 'outsider', 'platform-admin', 'anonymous'];

$expect = function (array $allowedRoles) use ($roles, $allow): array {
    return array_merge(array_fill_keys($roles, false), $allow($allowedRoles));
};

$members = ['school-admin', 'head-teacher', 'teacher', 'parent', 'pupil'];
$staff = ['school-admin', 'head-teacher', 'teacher'];

return [
    'roles' => $roles,

    'endpoints' => [
        // Identity
        'me' => $expect($members),

        // Enrolment
        'classes.index' => $expect($staff),
        'pupils.index' => $expect($staff),
        'pupils.show' => $expect($staff),
        'pupils.store' => $expect(['school-admin']),

        // Attendance
        'attendance.index' => $expect($staff),
        'attendance.store' => $expect($staff),

        // Grading
        'scores.index' => $expect($staff),
        'scores.update' => $expect($staff),

        // Fees
        'invoices.index' => $expect(['school-admin', 'parent', 'pupil']),
        'invoices.show.own' => $expect(['school-admin', 'parent', 'pupil']),
        'invoices.show.foreign' => $expect(['school-admin']),

        // Communication
        'announcements.index' => $expect($members),
        'announcements.show' => $expect($members),
        'announcements.store' => $expect(['school-admin', 'head-teacher']),

        // Audit trail
        'audit-logs.index' => $expect(['school-admin']),
    ],
];
