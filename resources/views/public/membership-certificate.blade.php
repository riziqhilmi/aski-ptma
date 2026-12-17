<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isCardVerification ? 'Verifikasi Kartu Anggota' : 'Verifikasi Sertifikat' }} {{ $document->number }} | ASKI-PTMA</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 48px 18px; background: #f1f5f9; color: #1e293b; font: 15px/1.55 Arial, sans-serif; }
        main { max-width: 700px; margin: 0 auto; overflow: hidden; border: 1px solid #e2e8f0; border-top: 5px solid #166534; border-radius: 18px; background: #fff; box-shadow: 0 18px 50px rgba(15, 23, 42, .09); }
        header { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 26px 32px 24px; border-bottom: 1px solid #e2e8f0; }
        .brand { display: flex; align-items: center; gap: 13px; }
        .brand-logo { display: block; width: 48px; height: 48px; flex: 0 0 auto; object-fit: contain; }
        .brand-name { margin: 0; color: #123b64; font-size: 14px; font-weight: 800; letter-spacing: .025em; }
        .brand-caption { margin: 2px 0 0; color: #64748b; font-size: 12px; }
        .secure-label { display: inline-flex; align-items: center; gap: 7px; color: #166534; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .secure-label svg, .status svg, footer svg { width: 19px; height: 19px; flex: 0 0 auto; }
        .content { padding: 30px 32px 32px; }
        .eyebrow { margin: 0; color: #166534; font-size: 12px; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
        h1 { margin: 5px 0 0; color: #123b64; font-size: 27px; line-height: 1.25; }
        .document-number { margin: 7px 0 22px; color: #64748b; font-size: 14px; }
        .status { display: flex; align-items: center; gap: 11px; margin-bottom: 20px; padding: 13px 15px; border: 1px solid #bbf7d0; border-radius: 12px; background: #f0fdf4; color: #166534; }
        .status strong { display: block; font-size: 14px; }
        .status span { display: block; margin-top: 1px; color: #64748b; font-size: 12px; }
        .holder { margin-bottom: 20px; padding: 18px 20px; border-radius: 13px; background: #f8fafc; }
        .holder-row { display: flex; align-items: center; gap: 16px; }
        .holder-image { display: block; width: 76px; height: 76px; flex: 0 0 auto; border: 1px solid #e2e8f0; background: #fff; object-fit: cover; }
        .holder-image.individual { border-radius: 50%; }
        .holder-image.institution { padding: 5px; border-radius: 13px; object-fit: contain; }
        .holder-label { margin: 0; color: #64748b; font-size: 12px; font-weight: 600; }
        .holder-name { margin: 4px 0 0; overflow-wrap: anywhere; color: #123b64; font-size: 24px; font-weight: 800; letter-spacing: -.02em; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
        .details div { min-width: 0; padding: 13px 15px; border: 1px solid #e8edf3; border-radius: 11px; }
        dt { color: #64748b; font-size: 12px; }
        dd { margin: 4px 0 0; overflow-wrap: anywhere; color: #1e293b; font-size: 14px; font-weight: 700; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-start; margin-top: 22px; }
        .download-button { display: inline-flex; min-height: 46px; align-items: center; justify-content: center; gap: 9px; padding: 11px 17px; border: 1px solid #166534; border-radius: 10px; background: #166534; color: #fff; font-size: 14px; font-weight: 700; text-decoration: none; transition: background-color .15s ease, box-shadow .15s ease; }
        .download-button:hover { background: #14532d; box-shadow: 0 5px 14px rgba(22, 101, 52, .18); }
        .download-button.secondary { border-color: #d5e1db; background: #fff; color: #166534; }
        .download-button.secondary:hover { background: #f0f7f3; }
        .download-button:focus-visible { outline: 3px solid #facc15; outline-offset: 3px; }
        .download-button svg { width: 18px; height: 18px; flex: 0 0 auto; }
        footer { display: flex; align-items: flex-start; gap: 10px; padding: 17px 32px; border-top: 1px solid #e8edf3; background: #fbfcfd; color: #64748b; font-size: 12px; }
        footer svg { color: #166534; }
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
            .holder-row { align-items: flex-start; gap: 12px; }
            .holder-image { width: 62px; height: 62px; }
            .holder-name { font-size: 21px; }
            .details { grid-template-columns: 1fr; gap: 9px; }
            .details div { padding: 11px 13px; }
            .download-button { width: 100%; }
            footer { padding: 15px 19px; }
        }
    </style>
</head>
<body>
    <main>
        <header>
            <div class="brand">
                <img class="brand-logo" src="{{ asset('images/logo-aski.png') }}" alt="Logo ASKI-PTMA">
                <div><p class="brand-name">ASKI-PTMA</p><p class="brand-caption">Verifikasi kartu dan sertifikat keanggotaan</p></div>
            </div>
            <div class="secure-label">
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 2.5 3.75 5v4.1c0 4.1 2.65 6.95 6.25 8.4 3.6-1.45 6.25-4.3 6.25-8.4V5L10 2.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="m7.4 9.9 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Verifikasi resmi
            </div>
        </header>
        <section class="content" aria-label="Ringkasan sertifikat">
            <p class="eyebrow">{{ $isCardVerification ? 'Kartu anggota ASKI-PTMA' : 'Sertifikat keanggotaan' }}</p>
            <h1>{{ $isCardVerification ? 'Verifikasi Kartu Anggota' : 'Verifikasi Sertifikat' }}</h1>
            <p class="document-number">Nomor anggota: <strong>{{ $memberNumber }}</strong></p>
            <div class="status" role="status">
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5"/><path d="m6.5 10.2 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <div><strong>{{ $isCardVerification ? 'Kartu anggota terdaftar di ASKI-PTMA' : 'Sertifikat terdaftar di ASKI-PTMA' }}</strong><span>Data anggota cocok dengan catatan resmi ASKI-PTMA.</span></div>
            </div>
            <div class="holder">
                <div class="holder-row">
                    @if ($holderImage)
                        <img class="holder-image {{ $isInstitution ? 'institution' : 'individual' }}" src="{{ $holderImage }}" alt="{{ $holderImageAlt }}">
                    @endif
                    <div>
                        <p class="holder-label">Sertifikat diterbitkan untuk</p>
                        <p class="holder-name">{{ $holderName }}</p>
                    </div>
                </div>
            </div>
            <dl class="details">
                <div><dt>Nomor anggota</dt><dd>{{ $memberNumber }}</dd></div>
                <div><dt>Tanggal diterbitkan</dt><dd>{{ $issuedAt ? \Illuminate\Support\Carbon::parse($issuedAt)->format('d/m/Y') : '—' }}</dd></div>
                <div><dt>Masa keanggotaan</dt><dd>{{ $periodStart ? \Illuminate\Support\Carbon::parse($periodStart)->format('d/m/Y') : '—' }} – {{ $periodEnd ? \Illuminate\Support\Carbon::parse($periodEnd)->format('d/m/Y') : '—' }}</dd></div>
                <div><dt>Status masa keanggotaan</dt><dd>{{ $periodIsCurrent ? 'Masih berlaku' : 'Masa berlaku berakhir' }}</dd></div>
            </dl>
            <div class="actions">
                @if ($isCardVerification && $cardDownloadUrl)
                    <a class="download-button" href="{{ $cardDownloadUrl }}">Unduh Kartu Anggota</a>
                    <a class="download-button secondary" href="{{ route('public.membership-certificates.download', ['token' => $document->snapshot['public_token']]) }}">Unduh Sertifikat</a>
                @else
                    <a class="download-button" href="{{ route('public.membership-certificates.download', ['token' => $document->snapshot['public_token']]) }}">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 2.75v9.5m0 0 3.5-3.5M10 12.25l-3.5-3.5M3.5 13.5v2.25c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25V13.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Unduh Sertifikat
                    </a>
                    @if ($cardDownloadUrl)
                        <a class="download-button secondary" href="{{ $cardDownloadUrl }}">Unduh Kartu Anggota</a>
                    @endif
                @endif
            </div>
        </section>
        <footer>
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M10 2.5 3.75 5v4.1c0 4.1 2.65 6.95 6.25 8.4 3.6-1.45 6.25-4.3 6.25-8.4V5L10 2.5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><path d="m7.4 9.9 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <p>Halaman verifikasi publik ASKI-PTMA. Informasi kontak pribadi dan data lain yang tidak diperlukan tidak ditampilkan.</p>
        </footer>
    </main>
</body>
</html>
