@php
    /*
     * Kartu 16:10  =>  288pt x 180pt  (4in x 2.5in)
     * Latar: public/images/Card.png (sudah tanpa bingkai foto, tanpa bar hijau & tanpa placeholder).
     * Bingkai emas logo/foto dibuat oleh kode ini, mengikuti bentuk gambar.
     */
    $bg = $cardBackground ?? public_path('images/Card.png');

    $name   = trim($data['name'] ?? '');
    $number = trim($data['member_number'] ?? '') ?: '—';

    $start = !empty($data['period_start']) ? \Illuminate\Support\Carbon::parse($data['period_start'])->format('d/m/Y') : '—';
    $end   = !empty($data['period_end'])   ? \Illuminate\Support\Carbon::parse($data['period_end'])->format('d/m/Y')   : '—';
    $validity = $start . ' - ' . $end;

    // ---------- Nama: 1 baris jika muat, jika panjang otomatis 2 baris ----------
    $nameLen    = max(1, mb_strlen($name));
    $nameSingle = 130 / ($nameLen * 0.70);
    if ($nameSingle >= 8) {
        $nameSize = min(11, $nameSingle);
        $nameLine = $nameSize + 1.5;
    } else {
        $nameSize = max(5.5, min(7.2, (2 * 130) / ($nameLen * 0.70)));
        $nameLine = $nameSize + 1;
    }

    // ---------- Nomor & masa berlaku: auto-shrink ----------
    // Nomor anggota & masa berlaku memakai ukuran font yang SAMA (agar seragam),
    // dipilih yang terbesar yang masih muat di kedua kolom.
    $numFit  = 125 / (max(1, mb_strlen($number))   * 0.72);
    $valFit  = 104 / (max(1, mb_strlen($validity)) * 0.62);
    $numSize = $valSize = max(5, min(9, $numFit, $valFit));

    $isIndividual = ($data['account_type'] ?? '') === 'individual';

    // ---------- Ukuran asli gambar (untuk bingkai yang mengikuti logo/foto) ----------
    $imgW = 0; $imgH = 0;
    if (!empty($profileImage)) {
        $info = null;
        if (str_starts_with($profileImage, 'data:')) {
            $raw  = base64_decode(substr($profileImage, strpos($profileImage, ',') + 1));
            $info = $raw ? @getimagesizefromstring($raw) : null;
        } else {
            $info = @getimagesize($profileImage);
        }
        if ($info && $info[0] > 0 && $info[1] > 0) {
            $imgW = $info[0];
            $imgH = $info[1];
        }
    }
    if ($imgW === 0) { $imgW = $isIndividual ? 3 : 1; $imgH = $isIndividual ? 4 : 1; }

    // Area bingkai (pt): pusat & ukuran maksimum luar
    $cx = 42.4;  $cy = 95.1;
    $maxW = 58.3; $maxH = 67.5;
    $border = 1.4;                  // tebal garis emas
    $pad    = $isIndividual ? 0 : 2.2; // jarak logo ke garis

    if ($isIndividual) {
        // Foto profil: bingkai tetap (potret), gambar di-crop "cover"
        $frameW = $maxW; $frameH = $maxH;
        $innerW = $frameW - 2 * $border;
        $innerH = $frameH - 2 * $border;
        $scale  = max($innerW / $imgW, $innerH / $imgH);
        $iw = $imgW * $scale; $ih = $imgH * $scale;
        $ix = ($innerW - $iw) / 2; $iy = ($innerH - $ih) / 2;
    } else {
        // Logo anggota/instansi: bingkai membungkus logo sesuai rasio aslinya
        $boxW  = $maxW - 2 * ($border + $pad);
        $boxH  = $maxH - 2 * ($border + $pad);
        $scale = min($boxW / $imgW, $boxH / $imgH);
        $iw = $imgW * $scale; $ih = $imgH * $scale;
        $innerW = $iw + 2 * $pad; $innerH = $ih + 2 * $pad;
        $frameW = $innerW + 2 * $border;
        $frameH = $innerH + 2 * $border;
        $ix = $pad; $iy = $pad;
    }
    $frameL = $cx - $frameW / 2;
    $frameT = $cy - $frameH / 2;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: 288pt 180pt; margin: 0; }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            width: 288pt;
            height: 179pt;            /* sedikit < 180pt agar tidak muncul halaman ke-2 */
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: "DejaVu Sans", sans-serif;
            color: #0f4a3a;
        }

        .card {
            position: absolute;
            top: 0; left: 0;
            width: 288pt;
            height: 180pt;
            overflow: hidden;
            page-break-inside: avoid;
            page-break-after: avoid;
        }

        .bg {
            position: absolute;
            top: 0; left: 0;
            width: 288pt;
            height: 180pt;
        }

        table { border-collapse: collapse; table-layout: fixed; }
        td    { vertical-align: middle; }

        /* ===== BINGKAI LOGO / FOTO (dibuat otomatis) ===== */
        .frame {
            position: absolute;
            left: {{ round($frameL, 2) }}pt;
            top: {{ round($frameT, 2) }}pt;
            width: {{ round($frameW, 2) }}pt;
            height: {{ round($frameH, 2) }}pt;
            border: {{ $border }}pt solid #d8a928;
            border-radius: 7pt;
            background: #ffffff;
            overflow: hidden;
        }
        .frame img {
            position: absolute;
            left: {{ round($ix, 2) }}pt;
            top: {{ round($iy, 2) }}pt;
            width: {{ round($iw, 2) }}pt;
            height: {{ round($ih, 2) }}pt;
        }

        /* ===== NAMA (tanpa bar) ===== */
        .name-box {
            position: absolute;
            left: 84pt;
            top: 80.5pt;
            width: 132pt;
            height: 19pt;
        }
        .name-box table { width: 132pt; height: 19pt; }
        .name-box td    { padding: 0; vertical-align: middle; }
        .name {
            font-weight: bold;
            color: #0f4a3a;
            font-size: {{ round($nameSize, 2) }}pt;
            line-height: {{ round($nameLine, 2) }}pt;
        }

        /* ===== QR (di dalam bracket) ===== */
        .qr {
            position: absolute;
            left: 238.5pt;
            top: 71.5pt;
            width: 33.5pt;
            height: 33.5pt;
        }

        /* ===== NOMOR ANGGOTA & MASA BERLAKU (tanpa bar) ===== */
        .field {
            position: absolute;
            top: 150.4pt;
            height: 13pt;
        }
        .field table { height: 13pt; }
        .field td    { padding: 0; vertical-align: middle; }
        .field .value {
            font-weight: bold;
            color: #0f4a3a;
            white-space: nowrap;
        }
        .f-number   { left: 13.2pt;  width: 125pt; }
        .f-number table   { width: 125pt; }
        .f-validity { left: 158.5pt; width: 104pt; }
        .f-validity table { width: 104pt; }
    </style>
</head>
<body>
    <div class="card">
        <img class="bg" src="{{ $bg }}" alt="">

        {{-- Logo anggota / instansi / foto profil, bingkai mengikuti gambar --}}
        @if (!empty($profileImage))
            <div class="frame">
                <img src="{{ $profileImage }}" alt="">
            </div>
        @endif

        {{-- Nama --}}
        <div class="name-box">
            <table><tr><td><div class="name">{{ $name }}</div></td></tr></table>
        </div>

        {{-- QR verifikasi --}}
        @if (!empty($verificationQr))
            <img class="qr" src="{{ $verificationQr }}" alt="QR verifikasi">
        @endif

        {{-- Nomor anggota --}}
        <div class="field f-number">
            <table><tr><td><div class="value" style="font-size: {{ round($numSize, 2) }}pt;">{{ $number }}</div></td></tr></table>
        </div>

        {{-- Masa berlaku --}}
        <div class="field f-validity">
            <table><tr><td><div class="value" style="font-size: {{ round($valSize, 2) }}pt;">{{ $validity }}</div></td></tr></table>
        </div>
    </div>
</body>
</html>
