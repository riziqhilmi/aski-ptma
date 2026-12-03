<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        html, body { width: 100%; height: 100%; margin: 0; padding: 0; }
        .page { position: relative; width: 100%; height: 100%; overflow: hidden; font-family: DejaVu Serif, serif; color: #171411; }
        .background { position: absolute; inset: 0; width: 100%; height: 100%; }
        .text { position: absolute; z-index: 2; line-height: 1.15; white-space: nowrap; }
        .cover { position: absolute; z-index: 1; background: #f8f6ef; }
        .individual .organization-cover { left: 15%; top: 26.1%; width: 70%; height: 4.5%; }
        .individual .organization { top: 27%; left: 10%; width: 80%; color: #63151b; text-align: center; font-size: 18pt; font-weight: bold; }
        .individual .name-cover { left: 38.5%; top: 61.5%; width: 53%; height: 3.7%; }
        .individual .name { left: 39.5%; top: 62.1%; max-width: 52%; font-size: 15pt; font-weight: bold; }
        .individual .number-cover { left: 38.5%; top: 64.7%; width: 53%; height: 3.7%; }
        .individual .number { left: 39.5%; top: 65.3%; max-width: 52%; font-size: 15pt; }
        .individual .label-cover { left: 8.5%; top: 68.4%; width: 26%; height: 3.6%; }
        .individual .institution-label { left: 10%; top: 69%; color: #63151b; font-size: 14pt; }
        .individual .issuer-cover { left: 38.5%; top: 68.4%; width: 53%; height: 7%; }
        .individual .issuer { left: 39.5%; top: 69%; max-width: 52%; white-space: normal; font-size: 14pt; }
        .individual .expiry-cover { left: 43%; top: 78.5%; width: 46%; height: 4%; }
        .individual .expiry { left: 43%; top: 79%; width: 46%; text-align: center; font-size: 16pt; font-weight: bold; }
        .individual .signature-cover { left: 34%; top: 84.7%; width: 56%; height: 5.6%; }
        .individual .signature { left: 34%; top: 85.2%; width: 56%; color: #63151b; text-align: center; white-space: normal; font-size: 11pt; }
        .institution .member-name { left: 12%; top: 43%; width: 76%; text-align: center; font-size: 22pt; font-weight: bold; }
        .institution .member-number { left: 64.5%; top: 71.5%; font-size: 14pt; }
        .institution .period { left: 61%; top: 75.5%; font-size: 14pt; }
    </style>
</head>
<body>
@php
    $isInstitution = ($data['account_type'] ?? null) === 'institution';
    $formatDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('d-m-Y');
@endphp
<main class="page {{ $isInstitution ? 'institution' : 'individual' }}">
    <img class="background" src="{{ $background }}" alt="">
    @if ($isInstitution)
        <div class="text member-name">{{ $data['institution_name'] ?: $data['name'] }}</div>
        <div class="text member-number">{{ $data['member_number'] }}</div>
        <div class="text period">{{ $formatDate($data['period_start']) }} – {{ $formatDate($data['period_end']) }}</div>
    @else
        <div class="cover organization-cover"></div>
        <div class="text organization">ASKI PTMA</div>

        <div class="cover name-cover"></div>
        <div class="text name">{{ $data['name'] }}</div>
        <div class="cover number-cover"></div>
        <div class="text number">{{ $data['member_number'] }}</div>

        <div class="cover label-cover"></div>
        <div class="text institution-label">Institusi</div>
        <div class="cover issuer-cover"></div>
        <div class="text issuer">Pengurus Pusat ASKI PTMA</div>

        <div class="cover expiry-cover"></div>
        <div class="text expiry">{{ $formatDate($data['period_end']) }}</div>
        <div class="cover signature-cover"></div>
        <div class="text signature">Pengurus Pusat ASKI PTMA</div>
    @endif
</main>
</body>
</html>
