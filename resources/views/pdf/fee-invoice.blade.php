<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Invoice {{ $invoice_number ?? '' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            background: #ffffff;
            padding: 40px;
        }

        /* ── Header ─────────────────────────────── */
        .header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px solid #111827;
            padding-bottom: 20px;
            margin-bottom: 28px;
        }
        .header-left  { vertical-align: top; }
        .header-right { vertical-align: top; text-align: right; }
        .school-name {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.3px;
        }
        .school-meta {
            font-size: 11px;
            color: #6b7280;
            margin-top: 4px;
            line-height: 1.6;
        }
        .invoice-label { text-align: right; }
        .invoice-label .word {
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .invoice-label .number {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-top: 2px;
            font-family: 'Courier New', monospace;
        }

        /* ── Status badge ────────────────────────── */
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-top: 6px;
        }
        .status-paid      { background: #dcfce7; color: #166534; }
        .status-partial   { background: #fef3c7; color: #92400e; }
        .status-pending   { background: #f3f4f6; color: #374151; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        /* ── Bill To / Invoice Meta ───────────────── */
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
        }
        .meta-box { width: 25%; vertical-align: top; padding-right: 12px; }
        .meta-box-right { width: 25%; vertical-align: top; text-align: right; }
        .meta-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #9ca3af;
            margin-bottom: 6px;
        }
        .meta-value {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
            line-height: 1.5;
        }
        .meta-sub {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        /* ── Fee table ───────────────────────────── */
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .fee-table thead tr {
            background: #1f2937;
            color: #ffffff;
        }
        .fee-table thead th {
            padding: 9px 12px;
            text-align: left;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .fee-table thead th.right { text-align: right; }
        .fee-table tbody tr { border-bottom: 1px solid #e5e7eb; }
        .fee-table tbody tr:last-child { border-bottom: none; }
        .fee-table tbody tr:nth-child(even) { background: #f9fafb; }
        .fee-table tbody td {
            padding: 9px 12px;
            font-size: 11.5px;
            color: #374151;
        }
        .fee-table tbody td.right { text-align: right; font-family: 'Courier New', monospace; }
        .fee-table tbody td.mono  { font-family: 'Courier New', monospace; }
        .badge-optional {
            display: inline-block;
            background: #ede9fe;
            color: #5b21b6;
            font-size: 9px;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
        }
        .badge-waived {
            display: inline-block;
            background: #f3f4f6;
            color: #6b7280;
            font-size: 9px;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            text-decoration: line-through;
        }

        /* ── Totals ──────────────────────────────── */
        .totals {
            width: 260px;
            margin-left: auto;
            margin-bottom: 28px;
            border-collapse: collapse;
        }
        .totals-row td {
            padding: 5px 0;
            font-size: 12px;
            border-bottom: 1px solid #f3f4f6;
        }
        .totals-row:last-child td { border-bottom: none; }
        .totals-label { color: #6b7280; }
        .totals-value { font-family: 'Courier New', monospace; font-weight: 600; text-align: right; }
        .totals-total td {
            background: #1f2937;
            color: #ffffff;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 700;
        }
        .totals-total td.totals-value { font-size: 14px; }
        .balance-due { color: #ef4444; }

        /* ── Footer ──────────────────────────────── */
        .footer {
            width: 100%;
            border-collapse: collapse;
            margin-top: 40px;
            border-top: 1px solid #e5e7eb;
            padding-top: 14px;
            font-size: 10px;
            color: #9ca3af;
        }
        .footer-left  { vertical-align: top; }
        .footer-right { vertical-align: top; text-align: right; }
        .footer strong { color: #6b7280; }

        /* ── Notes ───────────────────────────────── */
        .notes-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 20px;
            font-size: 11px;
            color: #92400e;
        }
        .notes-box strong { display: block; margin-bottom: 3px; color: #78350f; }
    </style>
</head>
<body>

    <!-- ── Header ─────────────────────────────────────────────────────── -->
    <table class="header">
        <tr>
            <td class="header-left">
                <div class="school-name">{{ $school_name }}</div>
                <div class="school-meta">
                    @if($school_address){{ $school_address }}<br/>@endif
                    @if($school_phone){{ $school_phone }}@endif
                    @if($school_email) &middot; {{ $school_email }}@endif
                </div>
            </td>
            <td class="header-right">
                <div class="invoice-label">
                    <div class="word">Invoice</div>
                    @if($invoice_number)
                        <div class="number">{{ $invoice_number }}</div>
                    @endif
                    <div>
                        <span class="status-badge status-{{ $invoice_status }}">{{ $invoice_status_label }}</span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- ── Bill To / Meta ─────────────────────────────────────────────── -->
    <table class="meta-grid">
        <tr>
            <td class="meta-box">
                <div class="meta-label">Bill To</div>
                <div class="meta-value">{{ $student_name }}</div>
                @if($student_email)
                    <div class="meta-sub">{{ $student_email }}</div>
                @endif
            </td>
            <td class="meta-box">
                <div class="meta-label">Class</div>
                <div class="meta-value">{{ $class_name ?? '—' }}</div>
                @if($session_name)
                    <div class="meta-sub">{{ $session_name }}</div>
                @endif
            </td>
            <td class="meta-box">
                <div class="meta-label">Term</div>
                <div class="meta-value">{{ $term_name }}</div>
            </td>
            <td class="meta-box-right">
                <div class="meta-label">Issued</div>
                <div class="meta-value">{{ $issued_date }}</div>
                @if($due_date)
                    <div class="meta-sub">Due: <strong>{{ $due_date }}</strong></div>
                @endif
            </td>
        </tr>
    </table>

    <!-- ── Fee Lines ──────────────────────────────────────────────────── -->
    <table class="fee-table">
        <thead>
            <tr>
                <th>Fee Description</th>
                <th>Type</th>
                <th class="right">Amount</th>
                <th class="right">Discount</th>
                <th class="right">Net</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($fees as $fee)
            <tr>
                <td>{{ $fee['fee_type'] ?? '—' }}</td>
                <td>
                    @if($fee['is_optional'])
                        <span class="badge-optional">Optional</span>
                    @else
                        <span style="color:#9ca3af;font-size:10px;">Mandatory</span>
                    @endif
                </td>
                <td class="right">{{ $fee['formatted_amount'] }}</td>
                <td class="right" style="color:#16a34a;">
                    @if($fee['has_discount'])
                        -{{ $fee['formatted_discount'] }}
                        @if($fee['discount_reason'])
                            <br/><span style="font-size:9px;color:#6b7280;">{{ $fee['discount_reason'] }}</span>
                        @endif
                    @else
                        <span style="color:#d1d5db;">—</span>
                    @endif
                </td>
                <td class="right" style="font-weight:600;">
                    @if($fee['is_waived'])
                        <span style="color:#9ca3af;text-decoration:line-through;">{{ $fee['formatted_net'] }}</span>
                    @else
                        {{ $fee['formatted_net'] }}
                    @endif
                </td>
                <td>
                    @if($fee['is_waived'])
                        <span class="badge-waived">Waived</span>
                    @else
                        <span style="color:#9ca3af;font-size:10px;">Active</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align:center;color:#9ca3af;padding:20px;">No fee lines recorded.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background:#1f2937;color:#ffffff;">
                <td colspan="4" style="padding:9px 12px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">Net Amount Payable</td>
                <td colspan="2" style="padding:9px 12px;font-size:13px;font-weight:700;text-align:right;font-family:'Courier New',monospace;">{{ $total_charged }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- ── Notes ─────────────────────────────────────────────────────── -->
    @if($notes)
    <div class="notes-box">
        <strong>Notes</strong>
        {{ $notes }}
    </div>
    @endif

    <!-- ── Payment History ────────────────────────────────────────────── -->
    {{-- Payment history intentionally omitted from invoice --}}

    <!-- ── Footer ──────────────────────────────────────────────────── -->
    <table class="footer">
        <tr>
            <td class="footer-left">
                <strong>{{ $school_name }}</strong><br/>
                Generated on {{ now()->format('d M Y, g:ia') }}
            </td>
            <td class="footer-right">
                @if($invoice_number)
                    <strong>{{ $invoice_number }}</strong><br/>
                @endif
                This is a computer-generated invoice.
            </td>
        </tr>
    </table>

</body>
</html>
