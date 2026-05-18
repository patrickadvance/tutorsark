<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>ID Card – {{ $holder['name'] }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page {
            margin-top: 0pt;
            margin-right: 0pt;
            margin-bottom: 0pt;
            margin-left: 0pt;
            size: 54mm 85.6mm;
        }

        html { margin: 0; padding: 0; }

        body {
            font-family: Arial, sans-serif;
            background: #ffffff;
            margin: 0;
            padding: 0;
            width: 54mm;
        }

        /* ── Card shell ─────────────────────────────────────── */
        .card {
            width: 54mm;
            height: 85.6mm;
            background: #ffffff;
            position: relative;
        }

        /* ── Header strip ────────────────────────────────────── */
        .card-header {
            background: #1e3a5f;
            color: #ffffff;
            padding: 2mm;
            text-align: center;
        }

        .school-name {
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.3pt;
            text-transform: uppercase;
        }

        .card-type {
            font-size: 5pt;
            letter-spacing: 1pt;
            text-transform: uppercase;
            background: #2d5a8e;
            color: #ffffff;
            text-align: center;
            padding: 1mm;
        }

        .card-verification {
            font-size: 5pt;
            letter-spacing: 1pt;
            text-transform: uppercase;
            background: #2d5a8e;
            color: #ffffff;
            text-align: center;
            padding: 1mm;
        }

        /* ── Photo (portrait — centered via table) ────────────── */
        .card-photo-wrap {
            text-align: center;
            padding: 2mm 0 1.5mm;
        }

        .card-photo-table {
            width: 28mm;
            height: 28mm;
            background: #e8edf3;
            border: 0.5mm solid #1e3a5f;
            border-radius: 1.5mm;
            margin: 0 auto;
        }

        .card-photo-cell {
            width: 28mm;
            height: 28mm;
            font-size: 5.5pt;
            color: #6b7280;
            text-align: center;
            vertical-align: middle;
        }

        /* ── Name ─────────────────────────────────────────────── */
        .card-name {
            text-align: center;
            font-size: 8pt;
            font-weight: 700;
            color: #1e3a5f;
            padding: 0 3mm 1.5mm;
            line-height: 1.2;
        }

        /* ── Info rows ────────────────────────────────────────── */
        .card-info {
            padding: 0 3.5mm 1.5mm;
        }

        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 1mm;
        }

        .info-label {
            display: table-cell;
            width: 13mm;
            color: #6b7280;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 5pt;
            letter-spacing: 0.2pt;
            vertical-align: middle;
        }

        .info-value {
            display: table-cell;
            color: #1f2937;
            font-weight: 600;
            font-size: 6pt;
            vertical-align: middle;
            text-transform: uppercase;
        }

        /* ── Divider ─────────────────────────────────────────── */
        .card-divider {
            height: 0.3mm;
            background: #e5e7eb;
            margin: 0 3mm;
        }

        /* ── Footer ──────────────────────────────────────────── */
        .card-footer {
            padding: 1.5mm 3mm 1.5mm;
            background: #f8fafc;
        }

        .card-number {
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.5pt;
            color: #1e3a5f;
            font-family: 'Courier New', monospace;
            margin-bottom: 2mm;
        }

        .footer-row {
            display: table;
            width: 100%;
        }

        .footer-cell {
            display: table-cell;
            width: 50%;
        }

        .footer-cell-label {
            color: #6b7280;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.2pt;
            display: block;
            margin-bottom: 0.3mm;
            font-size: 4.5pt;
        }

        .footer-cell-value {
            color: #1f2937;
            font-weight: 600;
            font-size: 5.5pt;
        }

        /* ── Accent bar ───────────────────────────────────────── */
        .card-accent {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 54mm;
            height: 2.5mm;
            background: #1e3a5f;
            border-top: 0.5mm solid #3b82f6;
        }

        /* ── Page break ──────────────────────────────────────── */
        .page-break {
            page-break-before: always;
        }

        /* ── Back page ───────────────────────────────────────── */
        .card-back-body {
            padding: 2mm 3mm 1.5mm;
            text-align: center;
        }

        .qr-label {
            font-size: 5pt;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.6pt;
            margin-bottom: 1.5mm;
            font-weight: 700;
        }

        .qr-wrapper {
            display: inline-block;
            border: 0.4mm solid #e5e7eb;
            border-radius: 1.5mm;
            background: #ffffff;
        }

        .qr-wrapper img {
            width: 28mm;
            height: 28mm;
            display: block;
        }

        .qr-sublabel {
            font-size: 4.5pt;
            color: #9ca3af;
            margin-top: 1mm;
            font-family: 'Courier New', monospace;
        }

        .back-divider {
            height: 0.3mm;
            background: #e5e7eb;
            margin: 1.5mm 3mm;
        }

        .return-policy {
            padding: 0 3mm 1mm;
            text-align: left;
        }

        .return-policy-title {
            font-size: 5pt;
            font-weight: 700;
            color: #1e3a5f;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            margin-bottom: 1mm;
        }

        .return-policy-text {
            font-size: 4.5pt;
            color: #4b5563;
            line-height: 1.4;
            margin-bottom: 1mm;
        }

        .back-contact {
            padding: 1mm 3mm;
            background: #f8fafc;
            border-top: 0.3mm solid #e5e7eb;
        }

        .back-contact-row {
            display: table;
            width: 100%;
        }

        .back-contact-cell {
            display: table-cell;
            width: 50%;
            font-size: 4.5pt;
            padding-right: 1.5mm;
            vertical-align: top;
        }

        .back-contact-label {
            color: #6b7280;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.2pt;
            display: block;
            margin-bottom: 0.3mm;
            font-size: 4pt;
        }

        .back-contact-value {
            color: #1f2937;
            font-weight: 500;
        }

        
        .card-photo-img {
            width: 28mm;
            height: 28mm;
            object-fit: cover;
            display: block;
            border-radius: 1.5mm;
            border: 0.5mm solid #1e3a5f;
        }

        /* ── Logo beside school name ───────────────────────────── */
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-logo-cell {
            width: 7mm;
            vertical-align: middle;
            padding-right: 1.5mm;
        }

        .card-logo-top {
            width: 5mm;
            height: 5mm;
            display: block;
            background: #ffffff;
            border-radius: 0.8mm;
            padding: 0.3mm;
        }

        .header-text-cell {
            vertical-align: middle;
            text-align: left;
        }
    </style>
</head>
<body>

<!-- ── Front Page ─────────────────────────────────────────────── -->
<div class="card">
    <div class="card-header">
        <table class="header-table"><tr>
            @if (!empty($school['logo']))
            <td class="header-logo-cell"><img src="{{ $school['logo'] }}" class="card-logo-top" alt="" /></td>
            @endif
            <td class="header-text-cell">
                <div class="school-name">{{ $school['name'] }}</div>
            </td>
        </tr></table>
    </div>

    <div class="card-type">{{ $holder['type'] }} Identification Card</div>

    <div class="card-photo-wrap">
        @if (!empty($holder['photo']))
            <img src="{{ $holder['photo'] }}" alt="{{ $holder['name'] }}" class="card-photo-img" />
        @else
            <table class="card-photo-table"><tr><td class="card-photo-cell">PHOTO<br/>HERE</td></tr></table>
        @endif
    </div>

    <div class="card-name">{{ $holder['name'] }}</div>

    <div class="card-info">
        <div class="info-row">
            <span class="info-label">{{ $holder['detail_label'] }}</span>
            <span class="info-value">{{ $holder['detail'] }}</span>
        </div>
        @if (!empty($holder['extra']))
        <div class="info-row">
            <span class="info-label">{{ $holder['type'] === 'Student' ? 'Session' : 'Type' }}</span>
            <span class="info-value">{{ $holder['extra'] }}</span>
        </div>
        @endif
        <div class="info-row">
            <span class="info-label">{{ $holder['type'] === 'Student' ? 'Adm No.' : 'Staff No.' }}</span>
            <span class="info-value">{{ $holder['number'] }}</span>
        </div>
        @if (!empty($card->rfid_uid))
        <div class="info-row">
            <span class="info-label">RFID</span>
            <span class="info-value">{{ $card->rfid_uid }}</span>
        </div>
        @endif
    </div>

    <div class="card-divider"></div>

    <div class="card-footer">
        <div class="card-number">{{ $card->card_number }}</div>
        <div class="footer-row">
            <div class="footer-cell">
                <span class="footer-cell-label">Issued</span>
                <span class="footer-cell-value">{{ $card->issued_at?->format('d M Y') ?? '—' }}</span>
            </div>
            <div class="footer-cell">
                <span class="footer-cell-label">Session</span>
                <span class="footer-cell-value">{{ $card->academicSession?->code ?? $card->identifiable?->academicClass?->session?->code ?? '—' }}</span>
            </div>
        </div>
    </div>

    <div class="card-accent"></div>
</div>

<!-- ── Back Page ─────────────────────────────────────────────── -->
<div class="card page-break">
    <div class="card-header">
        <table class="header-table"><tr>
            @if (!empty($school['logo']))
            <td class="header-logo-cell"><img src="{{ $school['logo'] }}" class="card-logo-top" alt="" /></td>
            @endif
            <td class="header-text-cell">
                <div class="school-name">{{ $school['name'] }}</div>
            </td>
        </tr></table>
    </div>

    <div class="card-verification">Card Verification &amp; Return Policy</div>

    <div class="card-back-body">
        <div class="qr-label">Scan to Verify Identity</div>
        <div class="qr-wrapper">
            <img src="{{ $qrCode }}" alt="QR Code" />
        </div>
        <div class="qr-sublabel">{{ $card->card_number }}</div>
    </div>

    <div class="back-divider"></div>

    <div class="return-policy">
        <div class="return-policy-title">Return Policy</div>
        <div class="return-policy-text">
            This card is the property of {{ $school['name'] }}. It must be returned upon
            request or upon separation from the institution. Tampering, altering, or
            transferring this card is prohibited and may result in disciplinary action.
        </div>
        <div class="return-policy-text">
            If found, please return to the school office. Report lost or stolen cards to
            administration immediately.
        </div>
    </div>

    @if ($school['address'] || $school['phone'])
    <div class="back-contact">
        <div class="back-contact-row">
            @if ($school['address'])
            <div class="back-contact-cell">
                <span class="back-contact-label">Address</span>
                <span class="back-contact-value">{{ $school['address'] }}</span>
            </div>
            @endif
            @if ($school['phone'])
            <div class="back-contact-cell">
                <span class="back-contact-label">Phone</span>
                <span class="back-contact-value">{{ $school['phone'] }}</span>
            </div>
            @endif
        </div>
    </div>
    @endif

    <div class="card-accent"></div>
</div>

</body>
</html>
