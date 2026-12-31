<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pendaftaran {{ $registration->registration_number }} - {{ $brand['name'] }}</title>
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
            line-height: 1.45;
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
            width: 794px;
            min-height: 1123px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }

        .template-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: fill;
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }

        .content {
            position: relative;
            z-index: 1;
            padding: 117px 76px 150px;
        }

        .sheet-plain {
            display: flex;
            flex-direction: column;
        }

        .sheet-plain .content {
            flex: 1;
            padding: 14px 48px 18px;
        }

        .plain-header {
            padding: 20px 48px 10px;
            text-align: center;
            background: #ffffff;
        }

        .plain-brand-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .plain-logo {
            height: 44px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .plain-brand-divider {
            width: 1.5px;
            height: 38px;
            background: #0b3d91;
        }

        .plain-brand-text {
            text-align: left;
            line-height: 1.1;
        }

        .plain-brand-title {
            font-size: 16px;
            font-weight: 800;
            color: #0b3d91;
            letter-spacing: 0.02em;
        }

        .plain-brand-sub {
            font-size: 15px;
            font-weight: 800;
            color: #0284c7;
            letter-spacing: 0.02em;
        }

        .plain-brand-name {
            font-size: 10px;
            font-weight: 600;
            color: #1e293b;
            margin-top: 2px;
        }

        .plain-header-rule {
            margin: 10px auto 5px;
            height: 1.5px;
            background: #0b3d91;
            width: 100%;
        }

        .plain-permit {
            margin: 0;
            font-size: 10.5px;
            font-weight: 600;
            color: #0f172a;
        }

        .plain-footer {
            margin-top: auto;
            padding: 12px 48px 18px;
            border-top: 2px solid #0b3d91;
            background: #ffffff;
            text-align: center;
            color: #0f172a;
        }

        .plain-socials {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px 14px;
            font-size: 10.5px;
            font-weight: 600;
            color: #0b3d91;
        }

        .plain-social-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .plain-social-sep {
            color: #94a3b8;
            font-weight: 400;
        }

        .plain-address {
            margin: 6px auto 0;
            max-width: 620px;
            font-size: 10px;
            line-height: 1.4;
            color: #334155;
        }

        .doc-header {
            text-align: center;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid #e2e8f0;
            border-bottom: 2px solid #0b3d91;
            border-radius: 8px;
            padding: 8px 14px 10px;
        }

        .doc-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #0b3d91;
        }

        .doc-subtitle {
            margin: 3px 0 0;
            font-size: 11.5px;
            color: #475569;
        }

        .doc-number {
            margin: 4px 0 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .paid-badge {
            display: inline-block;
            padding: 2px 9px;
            border: 1.5px solid #059669;
            border-radius: 5px;
            color: #047857;
            background: #ecfdf5;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.1em;
            vertical-align: middle;
        }

        .meta-wrap {
            display: flex;
            gap: 14px;
            align-items: stretch;
            margin-top: 12px;
        }

        .meta-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 18px;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(248, 250, 252, 0.92);
            border: 1px solid #e2e8f0;
            font-size: 11.5px;
        }

        .meta-span-2 {
            grid-column: 1 / -1;
        }

        .participant-photo-box {
            flex-shrink: 0;
            width: 149px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: rgba(248, 250, 252, 0.92);
            padding: 4px;
            display: flex;
        }

        .participant-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 5px;
            display: block;
        }

        .meta-label {
            color: #64748b;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 2px;
        }

        .meta-value {
            font-weight: 600;
            color: #0f172a;
        }

        .meta-sub {
            font-size: 11px;
            color: #475569;
        }

        .amount-box {
            margin-top: 14px;
            padding: 12px 16px;
            border-radius: 8px;
            background: rgba(239, 246, 255, 0.95);
            border: 1px solid #bfdbfe;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .amount-label {
            font-size: 10.5px;
            font-weight: 700;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .terbilang {
            margin: 3px 0 0;
            font-size: 12px;
            font-style: italic;
            color: #334155;
        }

        .amount-value {
            font-size: 22px;
            font-weight: 800;
            color: #0b3d91;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 12px;
            background: rgba(255, 255, 255, 0.94);
        }

        th {
            text-align: left;
            padding: 8px 10px;
            background: #0b3d91;
            color: #ffffff;
            font-size: 11px;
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
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        tr.total-row td {
            border-top: 2px solid #0b3d91;
            border-bottom: none;
            font-weight: 800;
            font-size: 13px;
            color: #0b3d91;
            padding-top: 10px;
        }

        .items-list {
            margin: 5px 0 0;
            padding-left: 16px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2px 14px;
            font-size: 10.5px;
            color: #475569;
        }

        .transfer-info {
            margin-top: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px dashed #cbd5e1;
            background: rgba(255, 255, 255, 0.92);
            font-size: 11px;
            color: #334155;
        }

        .transfer-info strong {
            color: #0f172a;
        }

        .facilities-box {
            margin-top: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: rgba(248, 250, 252, 0.92);
            font-size: 10.5px;
            color: #334155;
        }

        .facilities-title {
            margin: 0 0 5px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0b3d91;
        }

        .facilities-list {
            margin: 0;
            padding-left: 15px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2px 14px;
        }

        .footer {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            font-size: 11.5px;
        }

        .footer-note {
            max-width: 360px;
            font-size: 10.5px;
            color: #64748b;
        }

        .sign-box {
            text-align: center;
            min-width: 180px;
        }

        .sign-date {
            margin: 0;
            font-size: 11px;
            color: #475569;
        }

        .sign-stamp {
            margin: 10px auto;
            display: inline-block;
            padding: 3px 12px;
            border: 1.5px solid #059669;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            color: #047857;
            background: #ecfdf5;
        }

        .sign-name {
            margin: 0;
            font-weight: 700;
            color: #0f172a;
            border-top: 1px solid #94a3b8;
            padding-top: 5px;
        }

        .sign-role {
            margin: 2px 0 0;
            font-size: 10.5px;
            color: #64748b;
        }

        @media screen and (max-width: 820px) {
            body {
                padding: 12px 8px;
            }

            .sheet {
                width: 100%;
                min-height: auto;
            }

            .content {
                padding: 23% 9% 19%;
            }

            .sheet-plain .content {
                padding: 14px 18px 16px;
            }

            .plain-header {
                padding: 16px 18px 8px;
            }

            .plain-footer {
                padding: 12px 18px 16px;
            }

            .plain-social-sep {
                display: none;
            }

            .items-list,
            .facilities-list {
                grid-template-columns: 1fr;
            }
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            html,
            body {
                width: 210mm;
                height: 297mm;
                margin: 0;
                padding: 0;
                background: #ffffff;
            }

            .actions {
                display: none;
            }

            .sheet {
                width: 210mm;
                min-height: 297mm;
                height: 297mm;
                border: none;
                border-radius: 0;
                box-shadow: none;
                margin: 0;
                page-break-after: avoid;
            }

            .content {
                padding: 31mm 20mm 40mm;
            }

            .sheet-plain .content {
                padding: 4mm 15mm 6mm;
            }

            .plain-header {
                padding: 8mm 15mm 3mm;
            }

            .plain-footer {
                padding: 4mm 15mm 8mm;
            }

            .items-list,
            .facilities-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    @php
        $backUrl = request()->routeIs('admin.*')
            ? route('admin.registrations.show', $registration)
            : route('peserta.registrations.show', $registration);
    @endphp

    <div class="actions">
        <a href="{{ $backUrl }}" class="btn">
            &larr; Kembali ke Detail
        </a>
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            @if(!empty($isPlain))
                <a href="{{ request()->fullUrlWithQuery(['variant' => 'bg']) }}" class="btn">
                    Versi Dengan Background
                </a>
            @else
                <a href="{{ request()->url() }}" class="btn">
                    Versi Tanpa Background
                </a>
            @endif
            <button type="button" class="btn btn-primary" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <main class="sheet {{ !empty($isPlain) ? 'sheet-plain' : '' }}">
        @if(empty($isPlain))
            <img
                src="{{ asset('images/template_kwitansi.webp') }}"
                alt=""
                class="template-bg"
            >
        @else
            <header class="plain-header">
                <div class="plain-brand-row">
                    <img
                        src="{{ asset('logo-transparan.webp') }}"
                        alt="{{ $brand['name'] }}"
                        class="plain-logo"
                    >
                    <span class="plain-brand-divider" aria-hidden="true"></span>
                    <div class="plain-brand-text">
                        <div class="plain-brand-title">BBP</div>
                        <div class="plain-brand-sub">ACADEMY</div>
                        <div class="plain-brand-name">Berkah Bina Prestasi</div>
                    </div>
                </div>
                <div class="plain-header-rule"></div>
                <p class="plain-permit">
                    Nomor Ijin : {{ $brand['permit'] ?: 'PM.06.04/191/SA/VIII/2025' }}
                </p>
            </header>
        @endif

        <div class="content">
            <header class="doc-header">
                <h1 class="doc-title">BUKTI PENDAFTARAN</h1>
                <p class="doc-subtitle">
                    <span class="doc-number">No. {{ $registration->registration_number }}</span> · Dokumen Resmi Kepesertaan &amp; Investasi Pendidikan {{ $brand['name'] }}
                </p>
            </header>

            <div class="meta-wrap">
                @if(!empty($photoUrl))
                    <div class="participant-photo-box">
                        <img
                            src="{{ $photoUrl }}"
                            alt="Foto {{ $registration->user?->name ?? 'Peserta' }}"
                            class="participant-photo"
                        >
                    </div>
                @endif

                @php
                    $profile = $registration->user?->participantProfile;
                    $parentNames = collect([$profile?->father_name, $profile?->mother_name])
                        ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                        ->implode(' / ');
                @endphp

                <section class="meta-grid">
                    <div>
                        <div class="meta-label">Telah Diterima Dari</div>
                        <div class="meta-value">{{ $profile?->full_name ?: ($registration->user?->name ?? '-') }}</div>
                        <div class="meta-sub">
                            {{ $registration->user?->email ?? '' }}
                            @if($profile?->participant_phone)
                                · HP: {{ $profile->participant_phone }}
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="meta-label">ID Peserta</div>
                        <div class="meta-value" style="font-family: 'Courier New', Courier, monospace;">
                            {{ $registration->user?->participant_code ?? '-' }}
                        </div>
                        <div class="meta-sub">
                            Gelombang: {{ $registration->wave_name }}
                        </div>
                    </div>
                    <div>
                        <div class="meta-label">Orang Tua / Wali</div>
                        <div class="meta-value">{{ $parentNames !== '' ? $parentNames : '-' }}</div>
                        @if($profile?->parent_phone)
                            <div class="meta-sub">No. HP Ortu: {{ $profile->parent_phone }}</div>
                        @endif
                    </div>
                    <div>
                        <div class="meta-label">Program / Kelas</div>
                        <div class="meta-value">{{ $registration->courseClass?->name ?? '-' }}</div>
                        <div class="meta-sub">
                            {{ $registration->courseClass?->category ?? '' }}
                        </div>
                    </div>
                    <div>
                        <div class="meta-label">Alamat</div>
                        <div class="meta-sub" style="color: #0f172a; font-weight: 500;">
                            {{ $profile?->address ?: '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="meta-label">Tanggal Verifikasi Lunas</div>
                        <div class="meta-value">
                            {{ $registration->payment_verified_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') ?? '-' }} WIB
                        </div>
                        <div class="meta-sub">
                            Skema: {{ $registration->purchase_type === 'package' ? 'Paket 1 Kelas Penuh' : 'Fleksibel ('.($registration->meeting_count ?? 1).' Pertemuan)' }}
                        </div>
                    </div>
                </section>
            </div>

            <section class="amount-box">
                <div>
                    <div class="amount-label" style="display: flex; align-items: center; gap: 8px;">
                        <span>Jumlah Investasi</span>
                        <span class="paid-badge">LUNAS</span>
                    </div>
                    <p class="terbilang"># {{ $terbilang }} #</p>
                </div>
                <div class="amount-value">
                    Rp {{ number_format((int) $registration->total_amount, 0, ',', '.') }}
                </div>
            </section>

            <table>
                <thead>
                    <tr>
                        <th>Rincian Investasi</th>
                        <th class="right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>
                                {{ $registration->purchase_type === 'package' ? 'Kelas (Paket Penuh)' : 'Materi ('.($registration->meeting_count ?? 1).' Pertemuan Berurutan)' }}
                            </strong>
                            @if($items->isNotEmpty())
                                <ul class="items-list">
                                    @foreach($items as $item)
                                        <li>
                                            {{ $item->courseMaterial?->meeting_label ?? 'Pertemuan' }}: {{ $item->courseMaterial?->title ?? '-' }}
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
                    <tr>
                        <td>Ujian &amp; Sertifikat</td>
                        <td class="right">
                            Rp {{ number_format((int) $examFeeAmount, 0, ',', '.') }}
                        </td>
                    </tr>
                    @if($discountAmount > 0)
                        <tr>
                            <td>Penyesuaian / Diskon Paket{{ ($discountPercent ?? 0) > 0 ? ' ('.$discountPercent.'%)' : '' }}</td>
                            <td class="right">
                                -Rp {{ number_format((int) $discountAmount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    @if(!empty($merchandiseItems) && (int) ($merchandiseAmount ?? 0) > 0)
                        <tr>
                            <td>
                                <strong>Merchandise Resmi</strong>
                                <ul class="items-list">
                                    @foreach($merchandiseItems as $merch)
                                        <li>
                                            {{ $merch['name'] ?? '-' }} × {{ (int) ($merch['qty'] ?? 1) }}
                                            (Rp {{ number_format((int) ($merch['subtotal'] ?? 0), 0, ',', '.') }})
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="right">
                                Rp {{ number_format((int) $merchandiseAmount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td>Total Investasi Pendidikan</td>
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

            @if(!empty($facilities))
                <section class="facilities-box">
                    <p class="facilities-title">Fasilitas Peserta</p>
                    <ul class="facilities-list">
                        @foreach($facilities as $facility)
                            <li>{{ $facility }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <footer class="footer">
                <div class="footer-note">
                    <p style="margin: 0 0 3px;">
                        <strong>Catatan:</strong>
                    </p>
                    <p style="margin: 0;">
                        Dokumen ini diterbitkan secara elektronik oleh sistem {{ $brand['name'] }} sebagai bukti pendaftaran dan komitmen investasi pendidikan yang sah serta tidak memerlukan tanda tangan basah.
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
                    <p class="sign-role">Verifikator</p>
                </div>
            </footer>
        </div>

        @if(!empty($isPlain))
            @php
                $websiteText = $helpdesk['websites'][0] ?? 'www.bbpedu.com';
                $emailText = $helpdesk['email'] ?: 'info.bbpedu@gmail.com';
                $igText = ltrim((string) ($helpdesk['instagramHandle'] ?: 'bbpedu.official'), '@');
                $addressText = $helpdesk['address'] ?: 'Perumahan Mutiara Gading City, Cluster Manhattan, Blok M 10 No 19, Desa Setia Asih, Kecamatan Tarumajaya, Kabupaten Bekasi, Jawa Barat. Kode Pos : 17215';
            @endphp
            <footer class="plain-footer">
                <div class="plain-socials">
                    <span class="plain-social-item">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M2 12h20"></path>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        <span>{{ $websiteText }}</span>
                    </span>
                    <span class="plain-social-sep" aria-hidden="true">|</span>
                    <span class="plain-social-item">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                        </svg>
                        <span>{{ $emailText }}</span>
                    </span>
                    <span class="plain-social-sep" aria-hidden="true">|</span>
                    <span class="plain-social-item">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line>
                        </svg>
                        <span>{{ $igText }}</span>
                    </span>
                    <span class="plain-social-sep" aria-hidden="true">|</span>
                    <span class="plain-social-item">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path>
                        </svg>
                        <span>{{ $igText }}</span>
                    </span>
                </div>
                <p class="plain-address">{{ $addressText }}</p>
            </footer>
        @endif
    </main>
</body>
</html>
