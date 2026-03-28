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
        font-size: 14pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: #1e3a5f;
    }
    .school-meta { font-size: 7pt; color: #4b5563; margin-top: 2pt; }
    .doc-badge {
        display: inline-block;
        background-color: #1e3a5f;
        color: #ffffff;
        padding: 2pt 12pt;
        font-size: 7.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 2px;
        margin-top: 4pt;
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

    /* --- Aggregate --- */
    .toprow { width: 100%; border-collapse: collapse; border: 1pt solid #d1d5db; margin-bottom: 5pt; }
    .toprow-left  { vertical-align: top; padding: 0; border-right: 1pt solid #d1d5db; width: 54%; }
    .toprow-right { vertical-align: top; padding: 0; width: 46%; }

    /* Info pairs inside left col */
    .info-pair-table { width: 100%; border-collapse: collapse; margin-top: 3pt; }
    .info-pair-table td { vertical-align: top; padding: 3pt 6pt 3pt 0; }
    .info-pair-table .sep { border-left: 1pt solid #e5e7eb; padding-left: 8pt; }
    .info-pair-table .pad { padding-left: 8pt; }
    .i-lbl { font-size: 6.5pt; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.4px; }
    .i-val { font-size: 9pt; font-weight: bold; color: #111827; }
    .i-name { font-size: 11pt; font-weight: bold; color: #1e3a5f; line-height: 1.3; }
    .i-name-block {
        padding: 5pt 0 5pt 8pt;
        border-left: 3pt solid #1e3a5f;
        margin: 5pt 0 4pt 0;
    }

    /* Aggregate right col */
    .agg-col-hdr { background-color: #f1f5f9; padding: 3pt 7pt; font-size: 6.5pt; font-weight: bold; text-transform: uppercase; color: #475569; border-bottom: 1pt solid #d1d5db; }
    .agg-grid { width: 100%; border-collapse: collapse; }
    .agg-grid td { text-align: center; padding: 3pt 5pt; border-right: 1pt solid #f0f0f0; border-bottom: 1pt solid #f0f0f0; width: 50%; }
    .agg-grid td:nth-child(2) { border-right: none; }
    .agg-grid tr:last-child td { border-bottom: none; }
    .agg-lbl { font-size: 6pt; font-weight: bold; text-transform: uppercase; color: #9ca3af; }
    .agg-val { font-size: 12pt; font-weight: bold; color: #1e3a5f; line-height: 1.2; }
    .agg-sub { font-size: 7pt; font-weight: normal; color: #6b7280; }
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
    .remarks-row td { vertical-align: top; padding: 5pt 7pt; border-right: 1pt solid #e5e7eb; }
    .remarks-row td:last-child { border-right: none; }
    .r-lbl { font-size: 7pt; font-weight: bold; text-transform: uppercase; color: #6b7280; margin-bottom: 2pt; }
    .r-text { font-size: 8.5pt; color: #111827; min-height: 18pt; margin-bottom: 5pt; font-style: italic; }
    .sig-line { border-top: 1pt solid #9ca3af; padding-top: 2pt; }
    .sig-name { font-size: 7.5pt; color: #374151; font-weight: bold; }
    .sig-title { font-size: 6.5pt; color: #9ca3af; }
    .stamp-cell { vertical-align: top; padding: 5pt 7pt; width: 20%; }
    .stamp-box {
        border: 1pt dashed #d1d5db;
        height: 50pt;
        margin-bottom: 4pt;
        display: block;
    }
    .stamp-lbl { font-size: 6.5pt; color: #9ca3af; text-align: center; }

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

        {{-- School Header --}}
        <div class="school-header">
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
            <div style="margin-top:4pt;">
                <span class="doc-badge">Student Report Card</span>
            </div>
        </div>

        {{-- Compact: Student Info (left) + Performance Summary (right) side by side --}}
        <table class="toprow">
            <tr>
                {{-- Left: Student Info --}}
                <td class="toprow-left">
                    <div class="agg-col-hdr">Student Information</div>
                    <div class="i-name-block">
                        <div class="i-lbl">Student Name</div>
                        <div class="i-name">{{ $studentName }}</div>
                    </div>
                    <table class="info-pair-table">
                        <tr>
                            <td class="pad" style="width:50%">
                                <div class="i-lbl">Class</div>
                                <div class="i-val">{{ $className }}</div>
                            </td>
                            <td class="sep" style="width:50%">
                                <div class="i-lbl">Term</div>
                                <div class="i-val">{{ $termName }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="pad">
                                <div class="i-lbl">Academic Session</div>
                                <div class="i-val">{{ $sessionName ?: '---' }}</div>
                            </td>
                            <td class="sep">
                                <div class="i-lbl">Class Teacher</div>
                                <div class="i-val">{{ $teacherName ?? '---' }}</div>
                            </td>
                        </tr>
                    </table>
                </td>

                {{-- Right: Aggregate Performance --}}
                <td class="toprow-right">
                    <div class="agg-col-hdr">Performance Summary</div>
                    @if($studentResult)
                        <table class="agg-grid">
                            <tr>
                                <td>
                                    <div class="agg-lbl">Total Score</div>
                                    <div class="agg-val">{{ $studentResult['total_score'] }}</div>
                                </td>
                                <td>
                                    <div class="agg-lbl">Average</div>
                                    <div class="agg-val">{{ $studentResult['average_score'] }}</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="agg-lbl">GPA</div>
                                    <div class="agg-val">{{ $studentResult['gpa'] ?? '---' }}</div>
                                </td>
                                <td>
                                    <div class="agg-lbl">Position</div>
                                    <div class="agg-val">
                                        {{ $studentResult['class_position'] ? reportCardOrdinal((int) $studentResult['class_position']) : '---' }}
                                        @if(!empty($studentResult['class_size']))
                                            <span class="agg-sub">/ {{ $studentResult['class_size'] }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="agg-lbl">Offered</div>
                                    <div class="agg-val">{{ $studentResult['total_subjects'] ?? '---' }}</div>
                                </td>
                                <td>
                                    <div class="agg-lbl">Passed</div>
                                    <div class="agg-val">
                                        {{ $studentResult['subjects_passed'] ?? '---' }}
                                        @if(!empty($studentResult['total_subjects']))
                                            <span class="agg-sub">/ {{ $studentResult['total_subjects'] }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                        @if($studentResult['is_published'])
                            <div class="status-pill status-pill-pub">&#10003; Published{{ !empty($studentResult['published_at']) ? ' · ' . $studentResult['published_at'] : '' }}</div>
                        @else
                            <div class="status-pill status-pill-draft">&#9888; Draft &mdash; Not yet published</div>
                        @endif
                    @else
                        <div style="padding:8pt;text-align:center;font-size:8pt;color:#9ca3af;">No results computed</div>
                    @endif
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
                <tr>
                    <td style="width:40%">
                        <div class="r-lbl">Class Teacher's Remark</div>
                        <div class="r-text">{{ $studentResult['teacher_remarks'] ?? '---' }}</div>
                        <div class="sig-line">
                            @if(!empty($teacherName))<div class="sig-name">{{ $teacherName }}</div>@endif
                            <div class="sig-title">Class Teacher</div>
                        </div>
                    </td>
                    <td style="width:40%">
                        <div class="r-lbl">{{ $headTitle ?? 'Head Teacher' }}'s Remark</div>
                        <div class="r-text">{{ $studentResult['division_head_remarks'] ?? '---' }}</div>
                        <div class="sig-line">
                            @if(!empty($divisionHeadName))<div class="sig-name">{{ $divisionHeadName }}</div>@endif
                            <div class="sig-title">{{ $headTitle ?? 'Head Teacher' }}</div>
                        </div>
                    </td>
                    <td class="stamp-cell" style="width:20%">
                        <div class="r-lbl" style="text-align:center;">School Stamp</div>
                        <div class="stamp-box"></div>
                        <div class="stamp-lbl">Official Stamp</div>
                    </td>
                </tr>
            </table>
        </div>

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
