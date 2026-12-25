<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kwitansi {{ $registration->registration_number }} - {{ $brand['name'] }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px 16px;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .actions {
            max-width: 794px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            background: #ffffff;
            color: #0f172a;
        }

        .btn-primary {
            background: #0b3d91;
            border-color: #0b3d91;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #082e70;
        }

        .sheet {
            position: relative;
            max-width: 794px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }

        .accent-bar {
            height: 8px;
            background: linear-gradient(90deg, #0b3d91 0%, #0b3d91 72%, #f59e0b 72%, #f59e0b 100%);
        }

        .content {
            padding: 32px 36px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            border-bottom: 2px solid #0b3d91;
            padding-bottom: 20px;
        }

        .brand-name {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #0b3d91;
            letter-spacing: -0.02em;
        }

        .brand-tagline {
            margin: 3px 0 0;
            font-size: 12px;
            color: #475569;
        }

        .brand-contact {
            margin: 6px 0 0;
            font-size: 11px;
            color: #64748b;
        }

        .doc-title-wrap {
            text-align: right;
            flex-shrink: 0;
        }

        .doc-title {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #0f172a;
        }

        .doc-number {
            margin: 4px 0 8px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .paid-badge {
            display: inline-block;
            padding: 4px 12px;
            border: 2px solid #059669;
            border-radius: 6px;
            color: #047857;
            background: #ecfdf5;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.12em;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 24px;
            margin-top: 22px;
            padding: 16px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12.5px;
        }

        .meta-label {
            color: #64748b;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 2px;
        }

        .meta-value {
            font-weight: 600;
            color: #0f172a;
        }

        .amount-box {
            margin-top: 20px;
            padding: 16px 20px;
            border-radius: 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .amount-label {
            font-size: 11px;
            font-weight: 700;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .terbilang {
            margin: 4px 0 0;
            font-size: 12.5px;
            font-style: italic;
            color: #334155;
        }

        .amount-value {
            font-size: 24px;
            font-weight: 800;
            color: #0b3d91;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 13px;
        }

        th {
            text-align: left;
            padding: 10px 12px;
            background: #0b3d91;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        th.right,
        td.right {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        tr.total-row td {
            border-top: 2px solid #0b3d91;
            border-bottom: none;
            font-weight: 800;
            font-size: 14px;
            color: #0b3d91;
            padding-top: 12px;
        }

        .items-list {
            margin: 6px 0 0;
            padding-left: 16px;
            font-size: 11.5px;
            color: #475569;
        }

        .transfer-info {
            margin-top: 20px;
            padding: 14px 16px;
            border-radius: 8px;
            border: 1px dashed #cbd5e1;
            font-size: 12px;
            color: #334155;
        }

        .transfer-info strong {
            color: #0f172a;
        }

        .footer {
            margin-top: 28px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 24px;
            font-size: 12px;
        }

        .footer-note {
            max-width: 420px;
            font-size: 11px;
            color: #64748b;
        }

        .sign-box {
            text-align: center;
            min-width: 190px;
        }

        .sign-date {
            margin: 0;
            font-size: 11.5px;
            color: #475569;
        }

        .sign-stamp {
            margin: 12px auto;
            display: inline-block;
            padding: 4px 14px;
            border: 1.5px solid #059669;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            color: #047857;
            background: #ecfdf5;
        }

        .sign-name {
            margin: 0;
            font-weight: 700;
            color: #0f172a;
            border-top: 1px solid #94a3b8;
            padding-top: 6px;
        }

        .sign-role {
            margin: 2px 0 0;
            font-size: 11px;
            color: #64748b;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .actions {
                display: none;
            }

            .sheet {
                border: none;
                border-radius: 0;
                box-shadow: none;
                max-width: 100%;
            }

            .content {
                padding: 16px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('peserta.registrations.show', $registration) }}" class="btn">
            &larr; Kembali ke Detail
        </a>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            Cetak / Simpan PDF
        </button>
    </div>

    <main class="sheet">
        <div class="accent-bar"></div>
        <div class="content">
            <header class="header">
                <div>
                    <h1 class="brand-name">{{ $brand['name'] }}</h1>
                    @if(!empty($brand['tagline']))
                        <p class="brand-tagline">{{ $brand['tagline'] }}</p>
                    @endif
                    <p class="brand-contact">
                        @php
                            $contacts = array_filter([
                                $helpdesk['address'] ?? null,
                                !empty($helpdesk['whatsapp']) ? 'WA: '.$helpdesk['whatsapp'] : null,
                                $helpdesk['email'] ?? null,
                            ]);
                        @endphp
                        {{ implode(' · ', $contacts) }}
                    </p>
                </div>
                <div class="doc-title-wrap">
                    <h2 class="doc-title">KWITANSI</h2>
                    <p class="doc-number">KW/{{ $registration->registration_number }}</p>
                    <span class="paid-badge">LUNAS</span>
                </div>
            </header>

            <section class="meta-grid">
                <div>
                    <div class="meta-label">Telah Diterima Dari</div>
                    <div class="meta-value">{{ $registration->user?->name ?? '-' }}</div>
                    <div style="font-size: 11.5px; color: #475569;">
                        {{ $registration->user?->email ?? '' }}
                        @if($registration->user?->participantProfile?->phone)
                            · {{ $registration->user->participantProfile->phone }}
                        @endif
                    </div>
                </div>
                <div>
                    <div class="meta-label">No. Pendaftaran</div>
                    <div class="meta-value" style="font-family: 'Courier New', Courier, monospace;">
                        {{ $registration->registration_number }}
                    </div>
                    <div style="font-size: 11.5px; color: #475569;">
                        Gelombang: {{ $registration->wave_name }}
                    </div>
                </div>
                <div>
                    <div class="meta-label">Program / Kelas</div>
                    <div class="meta-value">{{ $registration->courseClass?->name ?? '-' }}</div>
                    <div style="font-size: 11.5px; color: #475569;">
                        {{ $registration->courseClass?->category ?? '' }}
                    </div>
                </div>
                <div>
                    <div class="meta-label">Tanggal Verifikasi Lunas</div>
                    <div class="meta-value">
                        {{ $registration->payment_verified_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') ?? '-' }} WIB
                    </div>
                    <div style="font-size: 11.5px; color: #475569;">
                        Skema: {{ $registration->purchase_type === 'package' ? 'Paket 1 Kelas Penuh' : 'Fleksibel ('.($registration->meeting_count ?? 1).' Pertemuan)' }}
                    </div>
                </div>
            </section>

            <section class="amount-box">
                <div>
                    <div class="amount-label">Jumlah Pembayaran</div>
                    <p class="terbilang"># {{ $terbilang }} #</p>
                </div>
                <div class="amount-value">
                    Rp {{ number_format((int) $registration->total_amount, 0, ',', '.') }}
                </div>
            </section>

            <table>
                <thead>
                    <tr>
                        <th>Rincian Pembayaran</th>
                        <th class="right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>
                                {{ $registration->purchase_type === 'package' ? 'Investasi Kelas (Paket Penuh)' : 'Investasi Materi ('.($registration->meeting_count ?? 1).' Pertemuan Berurutan)' }}
                            </strong>
                            @if($items->isNotEmpty())
                                <ul class="items-list">
                                    @foreach($items as $item)
                                        <li>
                                            {{ $item->courseMaterial?->meeting_label ?? 'Pertemuan' }} — {{ $item->courseMaterial?->title ?? '-' }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="right">
                            Rp {{ number_format((int) $registration->subtotal_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr>
                        <td>Pendaftaran</td>
                        <td class="right">
                            Rp {{ number_format((int) $registration->registration_fee_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                    @if($adjustmentAmount !== 0)
                        <tr>
                            <td>
                                {{ $adjustmentAmount > 0 ? 'Ujian & Sertifikat' : 'Penyesuaian / Diskon Paket' }}
                            </td>
                            <td class="right">
                                {{ $adjustmentAmount < 0 ? '-' : '' }}Rp {{ number_format(abs($adjustmentAmount), 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td>Total Dibayar</td>
                        <td class="right">
                            Rp {{ number_format((int) $registration->total_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <section class="transfer-info">
                <strong>Detail Transfer:</strong>
                @if($registration->bankAccount)
                    Tujuan {{ $registration->bankAccount->bank_name }} {{ $registration->bankAccount->account_number }} (a.n. {{ $registration->bankAccount->account_holder }}) ·
                @endif
                Pengirim: <strong>{{ $registration->payment_sender_name ?? '-' }}</strong> ({{ $registration->payment_bank_name ?? '-' }}) ·
                Tanggal Transfer: <strong>{{ $registration->payment_transferred_at?->translatedFormat('d F Y') ?? '-' }}</strong>
            </section>

            <footer class="footer">
                <div class="footer-note">
                    <p style="margin: 0 0 4px;">
                        <strong>Catatan:</strong>
                    </p>
                    <p style="margin: 0;">
                        Kwitansi ini diterbitkan secara elektronik oleh sistem {{ $brand['name'] }} sebagai bukti pembayaran yang sah dan tidak memerlukan tanda tangan basah.
                    </p>
                </div>
                <div class="sign-box">
                    <p class="sign-date">
                        {{ $registration->payment_verified_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y') ?? now()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}
                    </p>
                    <div>
                        <span class="sign-stamp">TERVERIFIKASI</span>
                    </div>
                    <p class="sign-name">{{ $registration->paymentVerifier?->name ?? 'Admin BBP Academy' }}</p>
                    <p class="sign-role">Verifikator Pembayaran</p>
                </div>
            </footer>
        </div>
    </main>
</body>
</html>
