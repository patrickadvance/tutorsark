@php
if (!function_exists('reportCardOrdinal')) {
    function reportCardOrdinal(int $n): string {
        $s = ['th', 'st', 'nd', 'rd'];
        $v = $n % 100;
        return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
    }
}

if (!function_exists('gradeBadgeClass')) {
    function gradeBadgeClass(string $grade): string {
        $letter = strtoupper(substr($grade, 0, 1));
        return match ($letter) {
            'A'      => 'g-a',
            'B'      => 'g-b',
            'C'      => 'g-c',
            'D', 'E' => 'g-d',
            default  => 'g-f',
        };
    }
}
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Card - {{ $student['name'] ?? '' }}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 9.5pt;
        color: #1a1a1a;
        line-height: 1.45;
    }

    /* --- Page --- */
    .page { width: 100%; }
    .page-break { page-break-after: always; }
    .page-inner { padding: 8mm 12mm 8mm 12mm; }

    /* --- Accent bars --- */
    .accent-bar    { background-color: #1e3a5f; height: 6pt; width: 100%; }
    .accent-bar-sm { background-color: #1e3a5f; height: 3pt; width: 100%; }

    /* --- School Header --- */
    .school-header {
        text-align: center;
        padding: 5pt 0 6pt 0;
        border-bottom: 1.5pt solid #1e3a5f;
        margin-bottom: 6pt;
    }
    .school-name {
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #1e3a5f;
        margin: 0;
        padding: 0;
    }
    .school-meta { font-size: 7pt; color: #4b5563; margin: 0; padding: 0; margin-top: 1pt; }
    .doc-badge {
        display: inline-block;
        background-color: #1e3a5f;
        color: #ffffff;
        padding: 1.5pt 10pt;
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-top: 2pt;
    }

    /* --- Info Grid (removed - replaced by toprow) --- */

    /* --- Status (removed - integrated into toprow) --- */

    /* --- Subject Table --- */
    .subject-table { width: 100%; border-collapse: collapse; font-size: 7.5pt; margin-bottom: 5pt; }
    .subject-table thead tr { background-color: #1e3a5f; color: #ffffff; }
    .subject-table th { padding: 3pt 2pt; text-align: center; font-weight: bold; font-size: 7pt; }
    .subject-table th.left { text-align: left; padding-left: 5pt; }
    .subject-table td { padding: 2pt 2pt; text-align: center; border-bottom: 1pt solid #f0f0f0; }
    .subject-table td.left { text-align: left; padding-left: 5pt; font-weight: 500; font-size: 7.5pt; }
    .subject-table tbody tr:nth-child(even) td { background-color: #f9fafb; }
    .sub-max { font-size: 6pt; font-weight: normal; color: #93c5fd; }
    .muted { color: #6b7280; }

    /* --- Grade Badges --- */
    .badge { display: inline; padding: 1pt 4pt; border-radius: 3pt; font-size: 7.5pt; font-weight: bold; }
    .g-a { background: #dcfce7; color: #166534; }
    .g-b { background: #d1fae5; color: #065f46; }
    .g-c { background: #fef9c3; color: #854d0e; }
    .g-d { background: #ffedd5; color: #9a3412; }
    .g-f { background: #fee2e2; color: #991b1b; }

    /* --- 3-panel info row --- */
    .tri-panel { width: 100%; border-collapse: collapse; margin-bottom: 5pt; }
    .tri-cell { vertical-align: top; border: 1pt solid #d1d5db; padding: 0; }
    .tri-spacer { padding: 0; border: none; width: 4pt; }

    /* Attendance inside tri-cell */
    .att-inner { width: 100%; border-collapse: collapse; }
    .att-inner td { text-align: center; padding: 2.5pt 2pt; border-right: 1pt solid #f0f0f0; border-bottom: 1pt solid #f0f0f0; width: 33.33%; white-space: nowrap; }
    .att-inner td:last-child { border-right: none; }
    .att-inner tr:last-child td { border-bottom: none; }

    /* Label-value row table (used in Student Info and Performance Summary) */
    .lv-table { width: 100%; border-collapse: collapse; }
    .lv-table tr { border-bottom: 1pt solid #f3f4f6; }
    .lv-table tr:last-child { border-bottom: none; }
    .lv-td-lbl { padding: 2.5pt 4pt 2.5pt 6pt; font-size: 6pt; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.3px; width: 45%; vertical-align: middle; white-space: nowrap; }
    .lv-td-val { padding: 2.5pt 6pt 2.5pt 4pt; font-size: 7.5pt; font-weight: bold; color: #111827; text-align: right; vertical-align: middle; white-space: nowrap; }

    /* Info pairs inside left col */
    .info-pair-table { width: 100%; border-collapse: collapse; }
    .info-pair-table td { vertical-align: top; padding: 2pt 0 2pt 0; }
    .info-pair-table .sep { border-left: 1pt solid #e5e7eb; padding-left: 6pt; }
    .info-pair-table .pad { padding-left: 6pt; padding-right: 3pt; }
    .i-lbl { font-size: 6pt; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.3px; margin: 0; padding: 0; }
    .i-val { font-size: 8.5pt; font-weight: bold; color: #111827; margin: 0; padding: 0; }
    .i-name { font-size: 10pt; font-weight: bold; color: #1e3a5f; line-height: 1.2; margin: 0; padding: 0; }
    .i-name-block {
        padding: 2pt 0 2pt 6pt;
        border-left: 3pt solid #1e3a5f;
        margin: 2pt 0 1pt 0;
    }

    /* Aggregate right col */
    .agg-col-hdr { background-color: #f1f5f9; padding: 2.5pt 7pt; font-size: 6.5pt; font-weight: bold; text-transform: uppercase; color: #475569; border-bottom: 1pt solid #d1d5db; }
    .agg-grid { width: 100%; border-collapse: collapse; }
    .agg-grid td { text-align: center; padding: 2.5pt 4pt; border-right: 1pt solid #f0f0f0; border-bottom: 1pt solid #f0f0f0; width: 33.33%; }
    .agg-grid td:last-child { border-right: none; }
    .agg-grid tr:last-child td { border-bottom: none; }
    .agg-lbl { font-size: 6pt; font-weight: bold; text-transform: uppercase; color: #9ca3af; margin: 0; padding: 0; }
    .agg-val { font-size: 10.5pt; font-weight: bold; color: #1e3a5f; line-height: 1.1; margin: 0; padding: 0; }
    .agg-sub { font-size: 6.5pt; font-weight: normal; color: #6b7280; }
    .status-pill {
        padding: 2pt 7pt;
        text-align: center;
        font-size: 7pt;
        font-weight: bold;
        border-top: 1pt solid #d1d5db;
    }
    .status-pill-pub   { background-color: #f0fdf4; color: #15803d; }
    .status-pill-draft { background-color: #fffbeb; color: #b45309; }

    /* --- Remarks + Authentication --- */
    .remarks-outer { border: 1pt solid #d1d5db; margin-bottom: 5pt; }
    .remarks-header {
        background-color: #f1f5f9;
        padding: 3pt 7pt;
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        border-bottom: 1pt solid #d1d5db;
    }
    .remarks-row { width: 100%; border-collapse: collapse; }
    .remarks-row td { vertical-align: middle; padding: 4pt 7pt; border-right: 1pt solid #e5e7eb; }
    .remarks-row td:last-child { border-right: none; }
    .r-lbl { font-size: 6.5pt; font-weight: bold; text-transform: uppercase; color: #6b7280; margin: 0; padding: 0; }
    .r-name { font-size: 8pt; font-weight: bold; color: #1e3a5f; margin: 0; padding: 0; margin-top: 1pt; }
    .r-text { font-size: 7.5pt; color: #374151; margin: 0; padding: 0; font-style: italic; }
    .stamp-cell { vertical-align: middle; padding: 4pt 7pt; text-align: center; }
    .stamp-box { border: 1pt dashed #d1d5db; height: 36pt; margin-bottom: 2pt; display: block; }
    .stamp-lbl { font-size: 6pt; color: #9ca3af; text-align: center; }

    /* --- Attendance Summary --- */
    .att-outer { border: 1pt solid #d1d5db; margin-bottom: 5pt; }
    .att-header {
        background-color: #f1f5f9;
        padding: 3pt 7pt;
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        border-bottom: 1pt solid #d1d5db;
    }
    .att-grid { width: 100%; border-collapse: collapse; }
    .att-grid td { text-align: center; padding: 4pt 5pt; border-right: 1pt solid #e5e7eb; }
    .att-grid td:last-child { border-right: none; }
    .att-lbl { font-size: 6pt; font-weight: bold; text-transform: uppercase; color: #9ca3af; }
    .att-val { font-size: 11pt; font-weight: bold; color: #1e3a5f; line-height: 1.2; }
    .att-val-present { color: #166534; }
    .att-val-absent  { color: #991b1b; }
    .att-val-late    { color: #92400e; }
    .att-val-excused { color: #1e40af; }

    /* --- TutorsArk Footer --- */
    .tutorsark-footer { margin-top: 5pt; border-top: 1pt solid #e5e7eb; padding-top: 3pt; }
    .footer-strip { font-size: 6.5pt; color: #9ca3af; display: table; width: 100%; }
    .footer-strip-left  { display: table-cell; text-align: left; }
    .footer-strip-right { display: table-cell; text-align: right; }
    .footer-strip strong { color: #1e3a5f; }
    .tutorsark-brand { font-size: 7pt; color: #9ca3af; }
    .tutorsark-brand strong { color: #1e3a5f; }
    .tutorsark-tagline { font-size: 6.5pt; color: #c0cad8; margin-top: 1pt; }
    .page-info { font-size: 6pt; color: #d1d5db; margin-top: 1pt; }

    /* --- Back page --- */
    .back-school-header { text-align: center; border-bottom: 1pt solid #d1d5db; padding-bottom: 6pt; margin-bottom: 10pt; }
    .back-school-name { font-size: 12pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #1e3a5f; }
    .section-heading {
        background-color: #1e3a5f;
        color: #ffffff;
        padding: 4pt 8pt;
        font-size: 8pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 0;
    }
    .scale-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-bottom: 12pt;
        border: 1pt solid #d1d5db;
    }
    .scale-table th {
        padding: 4pt 8pt;
        font-weight: bold;
        background-color: #f1f5f9;
        border-bottom: 1pt solid #d1d5db;
        border-right: 1pt solid #e5e7eb;
        text-align: center;
        font-size: 7.5pt;
    }
    .scale-table th.left { text-align: left; }
    .scale-table th:last-child { border-right: none; }
    .scale-table td { padding: 3.5pt 8pt; border-bottom: 1pt solid #f0f0f0; border-right: 1pt solid #f0f0f0; text-align: center; }
    .scale-table td.left { text-align: left; }
    .scale-table td:last-child { border-right: none; }
    .scale-table tbody tr:nth-child(even) td { background-color: #fafafa; }

    .legend-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-bottom: 12pt;
        border: 1pt solid #d1d5db;
    }
    .legend-table th { padding: 4pt 8pt; font-weight: bold; background-color: #f1f5f9; border-bottom: 1pt solid #d1d5db; border-right: 1pt solid #e5e7eb; text-align: left; }
    .legend-table th:last-child { border-right: none; }
    .legend-table td { padding: 3.5pt 8pt; border-bottom: 1pt solid #f0f0f0; border-right: 1pt solid #f0f0f0; }
    .legend-table td:last-child { border-right: none; }
    .legend-table tbody tr:nth-child(even) td { background-color: #fafafa; }

    .sign-line { border-top: 1pt solid #374151; margin-top: 28pt; padding-top: 3pt; }
    .sign-title { font-size: 7.5pt; font-weight: bold; color: #374151; }
    .sign-label { font-size: 7pt; color: #9ca3af; }

    .notice-box {
        border: 1pt solid #e5e7eb;
        background-color: #f9fafb;
        padding: 6pt 8pt;
        font-size: 7.5pt;
        color: #4b5563;
        margin-bottom: 12pt;
        line-height: 1.6;
    }
    .notice-title { font-weight: bold; font-size: 8pt; color: #1e3a5f; margin-bottom: 3pt; }

    /* --- Trait Assessment (back page) --- */
    .trait-table { width: 100%; border-collapse: collapse; border: 1pt solid #d1d5db; font-size: 8pt; margin-bottom: 12pt; }
    .trait-table thead tr { background-color: #1e3a5f; color: #ffffff; }
    .trait-table th { padding: 4pt 8pt; font-size: 8pt; font-weight: bold; text-align: center; border-right: 1pt solid #2d5385; }
    .trait-table th:last-child { border-right: none; }
    .trait-table .cat-col { vertical-align: top; padding: 4pt 8pt; border-right: 1pt solid #e5e7eb; width: 33.33%; }
    .trait-table .cat-col:last-child { border-right: none; }
    .trait-row { width: 100%; border-collapse: collapse; }
    .trait-row td { padding: 2pt 0; border-bottom: 1pt solid #f5f5f5; font-size: 7.5pt; }
    .trait-row td.tr-name { text-align: left; }
    .trait-row td.tr-val { text-align: right; font-weight: bold; white-space: nowrap; }
    .trait-row tr:last-child td { border-bottom: none; }
    .trait-muted { color: #9ca3af; font-weight: normal; }
</style>
</head>
<body>
@php
$totalMaxScore = collect($scoreTypes)->sum(fn ($st) => (float) ($st['max_score'] ?? 0));
$sessionName   = $academicClass['session']['name'] ?? '';
$className     = $academicClass['name'] ?? '';
$termName      = $activeTerm['name'] ?? '';
$studentName   = $student['name'] ?? 'Unknown';
$schoolName    = $school['name'] ?? '';
@endphp

{{-- =========================================================== --}}
{{--  PAGE 1 — FRONT                                             --}}
{{-- =========================================================== --}}
<div class="page page-break">
    <div class="accent-bar"></div>
    <div class="page-inner">

        {{-- School Header — logo left | school info centre | student avatar right --}}
        <table style="width:100%;border-collapse:collapse;border-bottom:1.5pt solid #1e3a5f;margin-bottom:4pt;">
            <tr>
                {{-- Left: school logo placeholder --}}
                <td style="width:13%;vertical-align:middle;padding:0 6pt 4pt 0;">
                    @if(!empty($school['logo_base64']))
                        <img src="{{ $school['logo_base64'] }}" style="width:44pt;height:44pt;object-fit:contain;display:block;" alt="School Logo" />
                    @else
                        <table style="width:44pt;height:44pt;border:1pt solid #d1d5db;background:#f1f5f9;border-collapse:collapse;">
                            <tr><td style="text-align:center;vertical-align:middle;font-size:5.5pt;color:#9ca3af;font-weight:bold;">SCHOOL<br/>LOGO</td></tr>
                        </table>
                    @endif
                </td>
                {{-- Centre: school name + meta --}}
                <td style="text-align:center;vertical-align:middle;padding:0 4pt 2pt 4pt;">
                    <div class="school-name">{{ $schoolName }}</div>
                    @if(!empty($school['address']))
                        <div class="school-meta">{{ $school['address'] }}</div>
                    @endif
                    @if(!empty($school['phone']) || !empty($school['email']))
                        <div class="school-meta">
                            @if(!empty($school['phone']))Tel: {{ $school['phone'] }}@endif
                            @if(!empty($school['phone']) && !empty($school['email'])) &nbsp;&#183;&nbsp; @endif
                            @if(!empty($school['email']))Email: {{ $school['email'] }}@endif
                        </div>
                    @endif
                    <div style="margin-top:2pt;">
                        <span class="doc-badge">{{ implode(' · ', array_filter([$sessionName, $termName, 'Performance Report'])) }}</span>
                    </div>
                </td>
                {{-- Right: student avatar --}}
                <td style="width:13%;vertical-align:middle;text-align:right;padding:0 0 4pt 6pt;">
                    @if(!empty($student['avatar_base64']))
                        <img src="{{ $student['avatar_base64'] }}" alt="{{ $studentName }}" style="width:44pt;height:44pt;border:2pt solid #1e3a5f;" />
                    @else
                        <table style="width:44pt;height:44pt;border:1.5pt solid #1e3a5f;background:#eef2f7;border-collapse:collapse;float:right;">
                            <tr><td style="text-align:center;vertical-align:middle;font-size:18pt;font-weight:bold;color:#1e3a5f;">{{ strtoupper(mb_substr($studentName, 0, 1)) }}</td></tr>
                        </table>
                    @endif
                </td>
            </tr>
        </table>

        {{-- Student Info · Performance Summary · Attendance — 3-column panel --}}
        <table class="tri-panel">
            <tr>
                {{-- Col 1: Student Info --}}
                <td class="tri-cell" style="width:40%;">
                    <div class="agg-col-hdr">Student Information</div>
                    <table class="lv-table">
                        <tr>
                            <td class="lv-td-lbl">Name</td>
                            <td class="lv-td-val" style="color:#1e3a5f;">{{ $studentName }}</td>
                        </tr>
                        <tr>
                            <td class="lv-td-lbl">Class</td>
                            <td class="lv-td-val">{{ $className }}</td>
                        </tr>
                        <tr>
                            <td class="lv-td-lbl">Adm. Number</td>
                            <td class="lv-td-val">{{ $student['admission_number'] ?? '---' }}</td>
                        </tr>
                        <tr>
                            <td class="lv-td-lbl">Gender</td>
                            <td class="lv-td-val">{{ $student['gender'] ? ucfirst($student['gender']) : '---' }}</td>
                        </tr>
                        <tr>
                            <td class="lv-td-lbl">Date of Birth</td>
                            <td class="lv-td-val">{{ $student['date_of_birth'] ?? '---' }}</td>
                        </tr>
                    </table>
                </td>

                <td class="tri-spacer"></td>

                {{-- Col 2: Performance Summary --}}
                <td class="tri-cell" style="width:30%;">
                    <div class="agg-col-hdr">Performance Summary</div>
                    @if($studentResult)
                        <table class="lv-table">
                            <tr>
                                <td class="lv-td-lbl">Total Score</td>
                                <td class="lv-td-val">{{ $studentResult['total_score'] }}</td>
                            </tr>
                            <tr>
                                <td class="lv-td-lbl">Average</td>
                                <td class="lv-td-val">{{ $studentResult['average_score'] }}</td>
                            </tr>
                            <tr>
                                <td class="lv-td-lbl">GPA</td>
                                <td class="lv-td-val">{{ $studentResult['gpa'] ?? '---' }}</td>
                            </tr>
                            <tr>
                                <td class="lv-td-lbl">Position</td>
                                <td class="lv-td-val">
                                    {{ $studentResult['class_position'] ? reportCardOrdinal((int) $studentResult['class_position']) : '---' }}
                                    @if(!empty($studentResult['class_size']))
                                        <span class="agg-sub">/ {{ $studentResult['class_size'] }}</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="lv-td-lbl">Subjects Offered</td>
                                <td class="lv-td-val">{{ $studentResult['total_subjects'] ?? '---' }}</td>
                            </tr>
                            <tr>
                                <td class="lv-td-lbl">Subjects Passed</td>
                                <td class="lv-td-val">
                                    {{ $studentResult['subjects_passed'] ?? '---' }}
                                    @if(!empty($studentResult['total_subjects']))
                                        <span class="agg-sub">/ {{ $studentResult['total_subjects'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    @else
                        <div style="padding:8pt;text-align:center;font-size:8pt;color:#9ca3af;">No results computed</div>
                    @endif
                </td>

                <td class="tri-spacer"></td>

                {{-- Col 3: Term Duration + Attendance --}}
                <td class="tri-cell" style="width:30%;padding:0;">
                    {{-- Term Duration --}}
                    <div class="agg-col-hdr">Term Duration</div>
                    <table class="att-inner">
                        <tr>
                            <td style="width:50%;text-align:left;">
                                <div class="att-lbl">Start</div>
                                <div style="font-size:7pt;font-weight:bold;color:#111827;white-space:nowrap;">{{ $attendance['term_start'] ?? '---' }}</div>
                            </td>
                            <td style="width:50%;text-align:left;border-right:none;">
                                <div class="att-lbl">End</div>
                                <div style="font-size:7pt;font-weight:bold;color:#111827;white-space:nowrap;">{{ $attendance['term_end'] ?? '---' }}</div>
                            </td>
                        </tr>
                    </table>

                    {{-- Attendance --}}
                    <div class="agg-col-hdr" style="border-top:1pt solid #d1d5db;">Attendance</div>
                    <table class="att-inner">
                        <tr>
                            <td>
                                <div class="att-lbl">School Days</div>
                                <div class="att-val">{{ $attendance['total_sessions'] ?? 0 }}</div>
                            </td>
                            <td>
                                <div class="att-lbl">Present</div>
                                <div class="att-val att-val-present">{{ $attendance['present'] ?? 0 }}</div>
                            </td>
                            <td>
                                <div class="att-lbl">Absent</div>
                                <div class="att-val att-val-absent">{{ $attendance['absent'] ?? 0 }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="att-lbl">Late</div>
                                <div class="att-val att-val-late">{{ $attendance['late'] ?? 0 }}</div>
                            </td>
                            <td>
                                <div class="att-lbl">Excused</div>
                                <div class="att-val att-val-excused">{{ $attendance['excused'] ?? 0 }}</div>
                            </td>
                            <td>
                                <div class="att-lbl">Att. %</div>
                                <div class="att-val">{{ $attendance['percentage'] !== null ? $attendance['percentage'] . '%' : '---' }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Subject Results Table --}}
        <table class="subject-table">
            <thead>
                <tr>
                    <th class="left">Subject</th>
                    @foreach($scoreTypes as $st)
                        <th>{{ $st['code'] }}<br><span class="sub-max">/{{ $st['max_score'] }}</span></th>
                    @endforeach
                    <th>Total<br><span class="sub-max">/{{ $totalMaxScore }}</span></th>
                    <th>Grade</th>
                    <th>GP</th>
                    <th>Remark</th>
                    <th>Position</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subjectBreakdown as $row)
                    <tr>
                        <td class="left">{{ $row['subject']['name'] }}</td>
                        @foreach($scoreTypes as $st)
                            <td>{{ $row['scores'][$st['id']] ?? '---' }}</td>
                        @endforeach
                        <td style="font-weight:bold;">{{ $row['total_score'] ?? '---' }}</td>
                        <td>
                            @if(!empty($row['grade']))
                                <span class="badge {{ gradeBadgeClass($row['grade']) }}">{{ $row['grade'] }}</span>
                            @else
                                <span class="muted">---</span>
                            @endif
                        </td>
                        <td class="muted">{{ $row['grade_point'] ?? '---' }}</td>
                        <td class="muted" style="font-size:7.5pt;">{{ $row['remark'] ?? '---' }}</td>
                        <td style="font-size:7.5pt;">
                            @if(!empty($row['class_position']))
                                {{ reportCardOrdinal((int) $row['class_position']) }}
                                @if(!empty($row['class_size']))<span class="muted">/{{ $row['class_size'] }}</span>@endif
                            @else
                                <span class="muted">---</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Remarks + Official Authentication --}}
        <div class="remarks-outer">
            <div class="remarks-header">Comments, Remarks &amp; Official Authentication</div>
            <table class="remarks-row">
                {{-- Row 1: Class Teacher --}}
                <tr style="border-bottom:1pt solid #e5e7eb;">
                    <td style="width:20%;border-right:1pt solid #e5e7eb;">
                        <div class="r-lbl">Class Teacher</div>
                        <div class="r-name">{{ $teacherName ?? '---' }}</div>
                    </td>
                    <td style="width:60%;">
                        <div class="r-text">{{ $studentResult['teacher_remarks'] ?? '---' }}</div>
                    </td>
                    <td class="stamp-cell" rowspan="2" style="width:20%;border-left:1pt solid #e5e7eb;vertical-align:middle;">
                        <div class="r-lbl" style="margin-bottom:2pt;">Official Stamp</div>
                        <div class="stamp-box"></div>
                        <div class="stamp-lbl">Stamp Here</div>
                    </td>
                </tr>
                {{-- Row 2: Division Head --}}
                <tr>
                    <td style="border-right:1pt solid #e5e7eb;">
                        <div class="r-lbl">{{ $headTitle ?? 'Head Teacher' }}</div>
                        <div class="r-name">{{ $divisionHeadName ?? '---' }}</div>
                    </td>
                    <td>
                        <div class="r-text">{{ $studentResult['division_head_remarks'] ?? '---' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Next Term Resumption / Promotion Status --}}
        @if(!empty($nextResumption) || ($isLastTerm && $isPromoted))
        <div style="margin-top:6pt;border:1pt solid #e5e7eb;border-radius:3pt;padding:4pt 8pt;display:table;width:100%;box-sizing:border-box;">
            @if(!empty($nextResumption))
            <div style="display:table-row;">
                <span style="display:table-cell;font-size:6.5pt;text-transform:uppercase;color:#6b7280;letter-spacing:0.04em;vertical-align:middle;">Next Term Resumption</span>
                <span style="display:table-cell;font-size:8pt;font-weight:bold;color:#1e3a5f;text-align:right;vertical-align:middle;">{{ $nextResumption }}</span>
            </div>
            @endif
            @if($isLastTerm && $isPromoted)
            <div style="display:table-row;{{ !empty($nextResumption) ? 'border-top:1pt solid #e5e7eb;' : '' }}">
                <span style="display:table-cell;font-size:6.5pt;text-transform:uppercase;color:#166534;letter-spacing:0.04em;vertical-align:middle;padding-top:3pt;">Promotion Status</span>
                <span style="display:table-cell;font-size:8pt;font-weight:bold;color:#15803d;text-align:right;vertical-align:middle;padding-top:3pt;">Promoted</span>
            </div>
            @endif
        </div>
        @endif

        {{-- TutorsArk Footer --}}
        <div class="tutorsark-footer">
            <div class="footer-strip">
                <span class="footer-strip-left">{{ $schoolName }} &#8226; {{ $termName }}{{ $sessionName ? ' • ' . $sessionName : '' }}</span>
                <span class="footer-strip-right">Generated by <strong>TutorsArk</strong> &#8226; Page 1 of 2</span>
            </div>
        </div>

    </div>
</div>


{{-- =========================================================== --}}
{{--  PAGE 2 — BACK                                              --}}
{{-- =========================================================== --}}
<div class="page">
    <div class="accent-bar-sm"></div>
    <div class="page-inner">

        {{-- Compact school header --}}
        <div class="back-school-header">
            <div class="back-school-name">{{ $schoolName }}</div>
            <div class="school-meta">
                {{ $termName }}{{ $sessionName ? ' • ' . $sessionName : '' }}
                &#8226; <em>{{ $studentName }}</em>
            </div>
        </div>

        {{-- Trait Assessment (3-column) --}}
        @if(!empty($traits))
            <div class="section-heading">Trait Assessment</div>
            <table class="trait-table" style="margin-bottom:12pt;">
                <thead>
                    <tr>
                        @foreach(array_keys($traits) as $catLabel)
                            <th>{{ $catLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @foreach($traits as $catLabel => $traitList)
                            <td class="cat-col">
                                <table class="trait-row" style="width:100%;">
                                    @foreach($traitList as $trait)
                                        <tr>
                                            <td class="tr-name">{{ $trait['name'] }}</td>
                                            <td class="tr-val">
                                                {{ $trait['rating_label'] ?? '—' }}
                                                @if(!empty($trait['rating']))<span class="trait-muted"> ({{ $trait['rating'] }})</span>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        @endif

        {{-- Grading System Scale --}}
        @if($gradingSystem)
            <div class="section-heading">Grading System &mdash; {{ $gradingSystem['name'] }}</div>
            <table class="scale-table">
                <thead>
                    <tr>
                        <th class="left">Grade</th>
                        <th>Score Range</th>
                        <th>Grade Point (GP)</th>
                        <th class="left">Performance Remark</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($gradingSystem['scales'] as $scale)
                        <tr>
                            <td class="left">
                                <span class="badge {{ gradeBadgeClass($scale['grade']) }}">{{ $scale['grade'] }}</span>
                            </td>
                            <td>{{ $scale['min_score'] }} - {{ $scale['max_score'] }}</td>
                            <td>{{ $scale['grade_point'] ?? '---' }}</td>
                            <td class="left">{{ $scale['remark'] ?? '---' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Score Type Legend --}}
        @if(count($scoreTypes) > 0)
            <div class="section-heading">Score Type Legend</div>
            <table class="legend-table">
                <thead>
                    <tr>
                        <th style="width:15%">Code</th>
                        <th>Full Name / Description</th>
                        <th style="width:20%">Maximum Score</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scoreTypes as $st)
                        <tr>
                            <td><strong>{{ $st['code'] }}</strong></td>
                            <td>{{ $st['name'] }}</td>
                            <td>{{ $st['max_score'] }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><strong>Total</strong></td>
                        <td>Cumulative total across all assessment types</td>
                        <td><strong>{{ $totalMaxScore }}</strong></td>
                    </tr>
                </tbody>
            </table>
        @endif

        {{-- Notice to Parents --}}
        <div class="notice-box">
            <div class="notice-title">Important Notice to Parents / Guardians</div>
            This report card is a confidential academic document issued by <strong>{{ $schoolName }}</strong>.
            Please review the results carefully with your child and contact the class teacher if you have any enquiries.
            Grades and scores reflect continuous assessment and examinations conducted during
            <strong>{{ $termName }}</strong>{{ $sessionName ? ', ' . $sessionName : '' }}.
            Retain this document for your records. Results once published are official.
        </div>

        {{-- TutorsArk Footer --}}
        <div class="tutorsark-footer">
            <div class="footer-strip">
                <span class="footer-strip-left">{{ $schoolName }} &#8226; {{ $termName }}{{ $sessionName ? ' • ' . $sessionName : '' }}</span>
                <span class="footer-strip-right">Generated by <strong>TutorsArk</strong> &#8226; Page 2 of 2</span>
            </div>
        </div>

    </div>
</div>

</body>
</html>
