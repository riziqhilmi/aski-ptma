<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        html, body { width: 100%; height: 100%; margin: 0; padding: 0; }
        .page { position: relative; width: 100%; height: 100%; overflow: hidden; color: #63151b; font-family: "DejaVu Serif", serif; }
        .background { position: absolute; inset: 0; width: 100%; height: 100%; }
        .overlay { position: absolute; z-index: 2; overflow: hidden; }
        .individual .profile-photo { left: 34.8%; top: 32.55%; width: 30.7%; height: 24.45%; border-radius: 8%; }
        .individual .value { left: 39.4%; width: 52%; height: 3.3%; font-size: 14pt; line-height: 1.15; white-space: normal; }
        .individual .name { top: 60.75%; }
        .individual .member-number { top: 64.65%; }
        .individual .institution-name { top: 68.5%; }
        .individual .verification-qr { left: 13.2%; top: 76.4%; width: 16.8%; height: 11.2%; }
        .individual .valid-until-label { left: 41%; top: 75.8%; width: 47%; height: 3%; color: #77110F; font-size: 14pt; line-height: 1.2; text-align: center; }
        .individual .valid-until-value { left: 41%; top: 79.1%; width: 47%; height: 3.5%; color: #000000; font-size: 16pt; font-weight: bold; line-height: 1.2; text-align: center; }
        .institution .member-logo-card { left: 80%; top: 17%; width: 8.8%; height: 12.6%; padding: 6px; border: 1px solid #d4a72c; border-radius: 9px; background: #e7e8ee; text-align: center; }
        .institution .member-logo { display: block; width: 100%; height: 100%; }
        .institution .verification-qr { left: 84%; top: 75.5%; width: 7%; height: 10%; }
        .institution .qr-label { left: 80%; top: 86.5%; width: 15%; height: 2%; color: #63151b; font-family: "DejaVu Sans", sans-serif; font-size: 7pt; text-align: center; }
        .institution .institution-name-value { left: 11%; top: calc(46% - 2px); width: 78%; height: 8%; color: #171411; font-size: 26pt; line-height: 1.15; text-align: center; }
        .institution .printed-details-cover { left: 32%; top: 69%; width: 50%; height: 11%; background-image: url("{{ $background }}"); background-repeat: no-repeat; background-size: 842pt 589.4pt; background-position: -269.44pt -471.52pt; }
        .institution .member-details-row { left: 25%; width: 50%; height: 3.5%; color: #171411; font-size: 13pt; line-height: 1.15; text-align: center; white-space: nowrap; }
        .institution .member-number-row { top: 76%; }
        .institution .period-row { top: 81.5%; }
        .institution .member-details-label { font-weight: bold; }
        .institution .member-details-value { font-weight: normal; }
        .individual .qr-label { left: 10.8%; top: 88.7%; width: 21.5%; height: 1.5%; color: #63151b; font-family: "DejaVu Sans", sans-serif; font-size: 5pt; text-align: center; }
    </style>
</head>
<body>
@php
    $isInstitution = ($data['account_type'] ?? null) === 'institution';
    $formatDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('d/m/Y');
    $formatLongDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
@endphp
<main class="page {{ $isInstitution ? 'institution' : 'individual' }}">
    <img class="background" src="{{ $background }}" alt="">

    @if ($isInstitution)
        @if (!empty($memberLogo))
            <div class="overlay member-logo-card">
                <img class="member-logo" src="{{ $memberLogo }}" alt="Logo institusi anggota">
            </div>
        @endif
        <div class="overlay printed-details-cover" aria-hidden="true"></div>
        <img class="overlay verification-qr" src="{{ $verificationQr }}" alt="QR verifikasi sertifikat">
        <div class="overlay qr-label">Pindai untuk verifikasi</div>
        <div class="overlay institution-name-value">{{ $data['institution_name'] ?: $data['name'] }}</div>
        <div class="overlay member-details-row member-number-row"><span class="member-details-label">Nomor Anggota:</span> <span class="member-details-value">{{ $data['member_number'] }}</span></div>
        <div class="overlay member-details-row period-row"><span class="member-details-label">Periode:</span> <span class="member-details-value">{{ $formatDate($data['period_start']) }} - {{ $formatDate($data['period_end']) }}</span></div>
    @else
        @if (!empty($profilePhoto))
            <img class="overlay profile-photo" src="{{ $profilePhoto }}" alt="Foto anggota">
        @endif
        <div class="overlay value name">{{ $data['name'] }}</div>
        <div class="overlay value member-number">{{ $data['member_number'] }}</div>
        <div class="overlay value institution-name">{{ $data['institution_name'] ?: 'Individu' }}</div>
        <img class="overlay verification-qr" src="{{ $verificationQr }}" alt="QR verifikasi sertifikat">
        <div class="overlay qr-label">Pindai untuk verifikasi</div>
        <div class="overlay valid-until-label">Berlaku sampai dengan:</div>
        <div class="overlay valid-until-value">{{ $formatLongDate($data['period_end']) }}</div>
    @endif
</main>
</body>
</html>
