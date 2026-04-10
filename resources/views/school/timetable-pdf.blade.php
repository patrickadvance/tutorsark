<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>{{ $title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page {
            size: A4 landscape;
            margin: 12mm 12mm 10mm 12mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            color: #000000;
            background: #ffffff;
        }

        /* ── Header ──────────────────────────────────────────────────────────── */
        .header {
            text-align: center;
            padding: 10pt 0 8pt;
        }

        .header-top {
            display: block;
            font-size: 18pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1pt;
            color: #000000;
            margin-bottom: 4pt;
        }

        .header-title {
            display: block;
            font-size: 10pt;
            font-weight: normal;
            color: #000000;
            letter-spacing: 0.2pt;
        }

        .header-sub {
            display: block;
            font-size: 8pt;
            color: #444444;
            margin-top: 3pt;
            font-style: italic;
        }

        /* ── Table ───────────────────────────────────────────────────────────── */
        .table-wrap {
            border: 1pt solid #000000;
            padding: 6pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead tr th {
            background-color: #000000;
            color: #ffffff;
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
            padding: 6pt 3pt;
            border: 1pt solid #000000;
        }

        thead tr th.col-period {
            text-align: left;
            width: 72pt;
        }

        /* Body rows */
        tbody tr td {
            font-size: 8.5pt;
            padding: 4pt 4pt;
            border: 0.5pt solid #888888;
            vertical-align: top;
            color: #000000;
        }

        tbody tr td.col-period {
            background-color: #f0f0f0;
            vertical-align: middle;
            white-space: nowrap;
            border-right: 1pt solid #000000;
        }

        .period-name {
            font-weight: bold;
            font-size: 8.5pt;
            color: #000000;
        }

        .period-time {
            font-size: 7.5pt;
            color: #333333;
            display: block;
            margin-top: 1pt;
        }

        /* Break rows */
        tbody tr.row-break td {
            background-color: #eeeeee;
            color: #555555;
            text-align: center;
            vertical-align: middle;
            font-style: italic;
            font-size: 8pt;
            padding: 3pt;
        }

        tbody tr.row-break td.col-period {
            text-align: left;
            background-color: #dddddd;
        }

        /* Even/odd via PHP-generated class */
        tbody tr.row-odd td:not(.col-period) {
            background-color: #ffffff;
        }

        tbody tr.row-even td:not(.col-period) {
            background-color: #f7f7f7;
        }

        /* Entry cell content */
        .entry {
            border-left: 2pt solid #000000;
            padding: 2pt 4pt;
        }

        .entry-code {
            font-weight: bold;
            font-size: 9pt;
            color: #000000;
        }

        .entry-name {
            font-size: 8pt;
            color: #000000;
            margin-top: 1pt;
        }

        .entry-detail {
            font-size: 8pt;
            color: #333333;
            margin-top: 1pt;
        }

        .entry-room {
            font-size: 7.5pt;
            color: #555555;
            margin-top: 1pt;
        }

        /* ── Footer ──────────────────────────────────────────────────────────── */
        .footer {
            padding: 5pt;
        }

        .footer-left {
            float: left;
            font-size: 7.5pt;
            color: #555555;
        }

        .footer-right {
            float: right;
            font-size: 7.5pt;
            color: #555555;
        }

        .footer-clear {
            clear: both;
        }
    </style>
</head>
<body>

    <div class="header">
        <span class="header-top">{{ $schoolName }}</span>
        <span class="header-title">{{ $title }}</span>
        @if (!empty(trim($subtitle)))
            <span class="header-sub">{{ $subtitle }}</span>
        @endif
    </div>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th class="col-period">Period / Time</th>
                @foreach ($days as $day)
                    <th>{{ $day['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($slots as $i => $slot)
                @php $rowClass = $slot['is_break'] ? 'row-break' : (($i % 2 === 0) ? 'row-even' : 'row-odd'); @endphp
                <tr class="{{ $rowClass }}">
                    {{-- Period label --}}
                    <td class="col-period">
                        <span class="period-name">{{ $slot['name'] }}</span>
                        <span class="period-time">{{ $slot['start_time'] }}–{{ $slot['end_time'] }}</span>
                    </td>

                    @foreach ($days as $day)
                        @php
                            $key   = $slot['key'] . '_' . $day['iso'];
                            $entry = $entryMap[$key] ?? null;
                        @endphp
                        <td>
                            @if ($slot['is_break'])
                                <span style="color:#555555;font-style:italic;">— break —</span>
                            @elseif ($entry)
                                <div class="entry">
                                    <div class="entry-code">{{ $entry['subjectCode'] }}</div>
                                    @if (!empty($entry['subjectName']))
                                        <div class="entry-name">{{ $entry['subjectName'] }}</div>
                                    @endif
                                    @if (!empty($entry['detail']))
                                        <div class="entry-detail">{{ $entry['detail'] }}</div>
                                    @endif
                                    @if (!empty($entry['room']))
                                        <div class="entry-room">{{ $entry['room'] }}</div>
                                    @endif
                                </div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <div class="footer">
        <span class="footer-left">{{ $schoolName }} &mdash; {{ $title }}</span>
        <span class="footer-right">Generated {{ now()->format('d M Y, H:i') }}</span>
        <div class="footer-clear"></div>
    </div>

</body>
</html>
