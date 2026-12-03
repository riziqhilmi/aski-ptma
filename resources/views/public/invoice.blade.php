<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Invoice {{ $invoice->number }} | ASKI-PTMA</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 48px 18px; background: #f1f5f9; color: #1e293b; font: 15px/1.55 Arial, sans-serif; }
        main { max-width: 660px; margin: 0 auto; overflow: hidden; border: 1px solid #e2e8f0; border-top: 5px solid #166534; border-radius: 18px; background: #fff; box-shadow: 0 18px 50px rgba(15, 23, 42, .09); }
        header { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 26px 32px 24px; border-bottom: 1px solid #e2e8f0; }
        .brand { display: flex; align-items: center; gap: 13px; }
        .brand-logo { display: block; width: 48px; height: 48px; flex: 0 0 auto; object-fit: contain; }
        .brand-name { margin: 0; color: #123b64; font-size: 14px; font-weight: 800; letter-spacing: .025em; }
        .brand-caption { margin: 2px 0 0; color: #64748b; font-size: 12px; }
        .secure-label { display: inline-flex; align-items: center; gap: 7px; color: #64748b; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .secure-label svg { width: 16px; height: 16px; color: #166534; }
        .content { padding: 30px 32px 32px; }
        .eyebrow { margin: 0; color: #166534; font-size: 12px; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
        h1 { margin: 5px 0 0; color: #123b64; font-size: 27px; line-height: 1.25; }
        .invoice-number { margin: 7px 0 22px; color: #64748b; font-size: 14px; }
        .status { display: flex; align-items: center; gap: 11px; margin-bottom: 20px; padding: 13px 15px; border: 1px solid {{ $invoice->status === 'paid' ? '#bbf7d0' : '#fcd34d' }}; border-radius: 12px; background: {{ $invoice->status === 'paid' ? '#f0fdf4' : '#fffbeb' }}; color: {{ $invoice->status === 'paid' ? '#166534' : '#854d0e' }}; }
        .status svg { width: 20px; height: 20px; flex: 0 0 auto; }
        .status strong { display: block; font-size: 14px; }
        .status span { display: block; margin-top: 1px; color: #64748b; font-size: 12px; }
        .amount-card { margin-bottom: 20px; padding: 18px 20px; border-radius: 13px; background: #f8fafc; }
        .amount-label { margin: 0; color: #64748b; font-size: 12px; font-weight: 600; }
        .amount { margin: 4px 0 0; color: #166534; font-size: 27px; font-weight: 800; letter-spacing: -.02em; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
        .details div { min-width: 0; padding: 13px 15px; border: 1px solid #e8edf3; border-radius: 11px; }
        dt { color: #64748b; font-size: 12px; }
        dd { margin: 4px 0 0; overflow-wrap: anywhere; color: #1e293b; font-size: 14px; font-weight: 700; }
        footer { display: flex; align-items: flex-start; gap: 10px; padding: 17px 32px; border-top: 1px solid #e8edf3; background: #fbfcfd; color: #64748b; font-size: 12px; }
        footer svg { width: 17px; height: 17px; flex: 0 0 auto; margin-top: 1px; color: #166534; }
        footer p { margin: 0; }
        @media (max-width: 520px) {
            body { padding: 20px 11px; }
            main { border-radius: 15px; }
            header { padding: 20px 19px; }
            .brand-logo { width: 44px; height: 44px; }
            .secure-label { font-size: 0; }
            .secure-label svg { width: 19px; height: 19px; }
            .content { padding: 24px 19px 22px; }
            h1 { font-size: 24px; }
            .amount { font-size: 25px; }
            .details { grid-template-columns: 1fr; gap: 9px; }
            .details div { padding: 11px 13px; }
            footer { padding: 15px 19px; }
        }
    </style>
</head>
<body>
    <main>
        <header>
            <div class="brand">
                <img class="brand-logo" src="{{ asset('images/logo-aski.png') }}" alt="Logo ASKI-PTMA">
                <div><p class="brand-name">ASKI-PTMA</p><p class="brand-caption">Verifikasi invoice keanggotaan</p></div>
            </div>
            <div class="secure-label">
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 2.5 3.75 5v4.1c0 4.1 2.65 6.95 6.25 8.4 3.6-1.45 6.25-4.3 6.25-8.4V5L10 2.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="m7.4 9.9 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Verifikasi resmi
            </div>
        </header>
        <section class="content" aria-label="Ringkasan invoice">
            <p class="eyebrow">Tagihan keanggotaan</p>
            <h1>Verifikasi Invoice</h1>
            <p class="invoice-number">Nomor invoice: <strong>{{ $invoice->number }}</strong></p>

            <div class="status" role="status">
                @if ($invoice->status === 'paid')
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5"/><path d="m6.5 10.2 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <div><strong>Pembayaran telah diterima</strong><span>Status invoice: Dibayar</span></div>
                @else
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5"/><path d="M10 5.8v4.5m0 3h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <div><strong>Invoice belum dibayar</strong><span>Status invoice: Belum dibayar</span></div>
                @endif
            </div>

            <div class="amount-card">
                <p class="amount-label">Total tagihan</p>
                <p class="amount">Rp{{ number_format((float) $invoice->amount, 0, ',', '.') }}</p>
            </div>

            <dl class="details">
                <div><dt>Durasi keanggotaan</dt><dd>{{ $invoice->duration_months }} bulan</dd></div>
                <div><dt>Tanggal terbit</dt><dd>{{ $invoice->issued_at?->format('d/m/Y') }}</dd></div>
                <div><dt>Jatuh tempo</dt><dd>{{ $invoice->due_at?->format('d/m/Y') }}</dd></div>
            </dl>
        </section>
        <footer>
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 2.5 3.75 5v4.1c0 4.1 2.65 6.95 6.25 8.4 3.6-1.45 6.25-4.3 6.25-8.4V5L10 2.5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><path d="m7.4 9.9 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <p>Halaman verifikasi publik ASKI-PTMA. Informasi pribadi dan bukti pembayaran tidak ditampilkan.</p>
        </footer>
    </main>
</body>
</html>
