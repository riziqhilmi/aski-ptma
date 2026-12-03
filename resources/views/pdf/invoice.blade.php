<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 42px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172554; font-size: 11px; line-height: 1.5; }
        h1 { margin: 0; font-size: 24px; color: #123b64; letter-spacing: 0.5px; }
        h2 { margin: 0 0 8px; font-size: 12px; color: #123b64; text-transform: uppercase; letter-spacing: 0.4px; }
        p { margin: 4px 0; }
        .muted { color: #64748b; }
        .brand { color: #166534; font-size: 12px; font-weight: bold; margin: 4px 0 2px; }
        .logo { width: 56px; height: 56px; }

        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #e2e8f0; margin-bottom: 16px; }
        .header-table td { vertical-align: top; padding-bottom: 14px; }
        .status-badge { display: inline-block; border-radius: 6px; padding: 6px 12px; font-size: 11px; font-weight: bold; letter-spacing: 0.5px; }
        .paid { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .unpaid { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }

        .watermark { position: fixed; top: 38%; left: 12%; width: 76%; z-index: -1; text-align: center; font-size: 86px; font-weight: bold; letter-spacing: 6px; transform: rotate(-35deg); }
        .watermark-paid { color: rgba(34, 197, 94, .10); }
        .watermark-unpaid { color: rgba(239, 68, 68, .10); }

        .banner-paid { margin: 0 0 18px; padding: 10px 14px; background: #f0fdf4; border-left: 4px solid #16a34a; color: #166534; border-radius: 4px; }

        .info-box { width: 100%; margin: 14px 0 20px; border-collapse: collapse; background: #f8fafc; border: 1px solid #e2e8f0; }
        .info-box td { padding: 10px 14px; vertical-align: top; border-right: 1px solid #e2e8f0; }
        .info-box td:last-child { border-right: none; }
        .label { display: block; color: #64748b; font-size: 9px; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }

        .parties { width: 100%; margin: 10px 0 20px; border-collapse: collapse; }
        .parties td { width: 50%; padding: 6px 12px 6px 0; vertical-align: top; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items th { padding: 10px; background: #f1f5f9; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; color: #475569; text-align: left; font-size: 9.5px; text-transform: uppercase; }
        .items td { padding: 12px 10px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right !important; }
        .total td { border-top: 2px solid #cbd5e1; border-bottom: 0; padding-top: 12px; font-size: 13px; font-weight: bold; }
        .total .amount { color: #166534; font-size: 14px; }

        .details { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .details td.col { width: 48%; vertical-align: top; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 14px; }
        .details td.spacer { width: 4%; }
        .detail-list { width: 100%; border-collapse: collapse; }
        .detail-list td { padding: 5px 0; border-bottom: 1px dashed #cbd5e1; font-size: 10.5px; }
        .detail-list tr:last-child td { border-bottom: none; }
        .detail-list td:first-child { color: #64748b; }
<<<<<<< HEAD

        .notice { margin-top: 4px; padding: 8px 10px; background: #fffbeb; border: 1px solid #fde68a; color: #78350f; border-radius: 4px; font-size: 10px; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; padding-top: 10px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 9px; text-align: center; }
=======
        .notice { margin-top: 8px; padding: 10px; background: #fffbeb; color: #78350f; }
        .verification { position: fixed; left: 0; bottom: 110px; width: 220px; text-align: left; }
        .verification img { display: block; width: 132px; height: 132px; }
        .verification p { width: 190px; margin-top: 6px; color: #64748b; font-size: 9px; }
        .footer { margin-top: 30px; padding: 12px 0 125px; border-top: 1px solid #e2e8f0; color: #64748b; font-size: 9px; }
>>>>>>> 5f02437d32bc1939a857440de29a86b5d13458ab
    </style>
</head>
<body>
    @php
        $isPaid = $invoice->status === 'paid';
        $verifiedPayment = $invoice->payments->firstWhere('status', \App\Models\Payment::VERIFIED);
    @endphp

    <div class="watermark {{ $isPaid ? 'watermark-paid' : 'watermark-unpaid' }}">
        {{ $isPaid ? 'DIBAYAR' : 'BELUM DIBAYAR' }}
    </div>

    <table class="header-table">
        <tr>
            <td>
                <img class="logo" src="{{ public_path('images/logo-aski.png') }}" alt="Logo ASKI-PTMA">
                <p class="brand">ASKI-PTMA</p>
                <h1>INVOICE TAGIHAN</h1>
                <p class="muted">Tagihan Keanggotaan Resmi</p>
            </td>
            <td class="right">
                <span class="status-badge {{ $isPaid ? 'paid' : 'unpaid' }}">
                    {{ $isPaid ? 'STATUS: DIBAYAR (LUNAS)' : 'STATUS: BELUM DIBAYAR' }}
                </span>
            </td>
        </tr>
    </table>

    @if ($verifiedPayment)
        <div class="banner-paid">
            <strong>Pembayaran Diterima:</strong> Pembayaran telah diverifikasi pada {{ ($verifiedPayment->reviewed_at ?? $verifiedPayment->created_at)?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
        </div>
    @endif

    <table class="info-box">
        <tr>
            <td style="width: 34%;"><span class="label">Nomor Invoice</span><strong>{{ $invoice->number }}</strong></td>
            <td style="width: 33%;"><span class="label">Tanggal Diterbitkan</span><strong>{{ $invoice->issued_at?->format('d/m/Y') }}</strong></td>
            <td style="width: 33%;"><span class="label">Batas Jatuh Tempo</span><strong>{{ $invoice->due_at?->format('d/m/Y') }}</strong></td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <span class="label">Ditagihkan Kepada</span>
                <strong style="font-size: 12px;">{{ $invoice->user->name }}</strong><br>
                <span class="muted">{{ $invoice->user->email }}</span>
            </td>
            <td>
                <span class="label">Detail Layanan</span>
                <strong>Keanggotaan ASKI-PTMA ({{ $invoice->duration_months }} Bulan)</strong><br>
                <span class="muted">Asosiasi Sentra Kekayaan Intelektual PTMA</span>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 54%;">Deskripsi Tagihan</th>
                <th class="right" style="width: 15%;">Qty</th>
                <th class="right" style="width: 25%;">Subtotal (IDR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>Iuran Keanggotaan ASKI-PTMA ({{ $invoice->duration_months }} bulan)</td>
                <td class="right">1</td>
                <td class="right">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="total">
                <td colspan="3" class="right">Total Tagihan</td>
                <td class="right amount">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="details">
        <tr>
            <td class="col">
                <h2>Status & Verifikasi</h2>
                @if ($verifiedPayment)
                    <table class="detail-list">
                        <tr><td>Status Pembayaran</td><td class="right"><strong>Dibayar / Terverifikasi</strong></td></tr>
                        <tr><td>Waktu Verifikasi</td><td class="right">{{ ($verifiedPayment->reviewed_at ?? $verifiedPayment->created_at)?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td></tr>
                    </table>
                @else
                    <p class="muted" style="margin: 0;">Menunggu pembayaran dan verifikasi bukti transfer oleh admin.</p>
                @endif
            </td>
            <td class="spacer"></td>
            <td class="col">
                <h2>Informasi Rekening Tujuan</h2>
                @if (! $isPaid && $setting->isConfigured())
                    <table class="detail-list">
                        <tr><td>Nama Bank</td><td class="right"><strong>{{ $setting->bank_name }}</strong></td></tr>
                        <tr><td>Nomor Rekening</td><td class="right"><strong>{{ $setting->account_number }}</strong></td></tr>
                        <tr><td>Atas Nama</td><td class="right">{{ $setting->account_holder }}</td></tr>
                    </table>
                @elseif (! $isPaid)
                    <div class="notice">Instruksi rekening belum diatur. Silakan hubungi Admin ASKI-PTMA.</div>
                @else
                    <p class="muted" style="margin: 0;">Tagihan ini telah lunas. Tidak diperlukan pembayaran lebih lanjut.</p>
                @endif
            </td>
        </tr>
    </table>

<<<<<<< HEAD
    <footer class="footer">
        Dokumen ini diterbitkan secara sah oleh sistem ASKI-PTMA. Nominal dan status mengikuti data tagihan terbaru.
    </footer>
=======
    <footer class="footer">Dokumen ini diterbitkan oleh ASKI-PTMA. Nominal dan status mengikuti data tagihan pada sistem.</footer>

    <section class="verification">
        <img src="{{ $qrCodePath }}" alt="QR untuk memverifikasi invoice secara publik">
        <p>Pindai untuk memverifikasi invoice secara publik</p>
    </section>
>>>>>>> 5f02437d32bc1939a857440de29a86b5d13458ab
</body>
</html>