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

    /*
     * ---------- Render bingkai + foto menjadi 1 gambar PNG (presisi) ----------
     * DomPDF tidak bisa memotong gambar dengan sudut membulat & posisi "absolute"
     * di dalam border kadang bergeser. Karena itu bingkai emas, foto (crop "cover"),
     * dan sudut membulat digambar sekali lewat GD, lalu ditempel sebagai 1 gambar.
     * Jika GD tidak tersedia / gambar gagal dibaca, otomatis memakai bingkai CSS.
     */
    $framed = null;
    if (!empty($profileImage) && function_exists('imagecreatetruecolor')) {
        try {
            $raw = str_starts_with($profileImage, 'data:')
                ? base64_decode(substr($profileImage, strpos($profileImage, ',') + 1))
                : @file_get_contents($profileImage);
            $src = $raw ? @imagecreatefromstring($raw) : false;

            if ($src) {
                $sw = imagesx($src); $sh = imagesy($src);
                $S  = 16;                                   // px per pt (supersample 2x, lalu diperkecil)
                $W  = (int) round($frameW * $S);
                $H  = (int) round($frameH * $S);
                $R  = 7 * $S;                               // radius luar (7pt)
                $B  = (int) round($border * $S);            // tebal garis emas
                $ri = max(0, $R - $B);                      // radius dalam

                // rentang x pada baris y untuk persegi membulat
                $span = function ($x1, $y1, $x2, $y2, $r, $y) {
                    $dy = 0;
                    if ($y < $y1 + $r)      { $dy = ($y1 + $r) - $y; }
                    elseif ($y > $y2 - $r)  { $dy = $y - ($y2 - $r); }
                    $dx = $r > 0 ? $r - sqrt(max(0, $r * $r - $dy * $dy)) : 0;
                    return [(int) ceil($x1 + $dx), (int) floor($x2 - $dx)];
                };

                $cv = imagecreatetruecolor($W, $H);
                imagealphablending($cv, false);
                imagesavealpha($cv, true);
                imagefill($cv, 0, 0, imagecolorallocatealpha($cv, 216, 169, 40, 127));

                // 1) bingkai emas (gradasi vertikal)
                $stops = [[246, 218, 110], [216, 169, 40], [232, 190, 70]];
                for ($y = 0; $y < $H; $y++) {
                    $t = $H > 1 ? $y / ($H - 1) : 0;
                    $seg = $t < 0.5 ? 0 : 1;
                    $u   = $t < 0.5 ? $t * 2 : ($t - 0.5) * 2;
                    $c1 = $stops[$seg]; $c2 = $stops[$seg + 1];
                    $col = imagecolorallocate($cv,
                        (int) ($c1[0] + ($c2[0] - $c1[0]) * $u),
                        (int) ($c1[1] + ($c2[1] - $c1[1]) * $u),
                        (int) ($c1[2] + ($c2[2] - $c1[2]) * $u));
                    [$xa, $xb] = $span(0, 0, $W - 1, $H - 1, $R, $y);
                    imageline($cv, $xa, $y, $xb, $y, $col);
                }

                // 2) area dalam
                $ix0 = $B; $iy0 = $B; $ix1 = $W - 1 - $B; $iy1 = $H - 1 - $B;
                $inW = $ix1 - $ix0 + 1; $inH = $iy1 - $iy0 + 1;

                if ($isIndividual) {
                    // crop "cover": isi penuh area dalam, fokus agak ke atas (wajah)
                    $tr = $inW / $inH;
                    if ($sw / $sh > $tr) { $cropH = $sh; $cropW = $sh * $tr; $cropX = ($sw - $cropW) / 2; $cropY = 0; }
                    else                 { $cropW = $sw; $cropH = $sw / $tr; $cropX = 0; $cropY = ($sh - $cropH) * 0.2; }
                    $ph = imagecreatetruecolor($inW, $inH);
                    imagefill($ph, 0, 0, imagecolorallocate($ph, 255, 255, 255));
                    imagecopyresampled($ph, $src, 0, 0, (int) $cropX, (int) $cropY, $inW, $inH, (int) $cropW, (int) $cropH);
                    for ($y = $iy0; $y <= $iy1; $y++) {
                        [$xa, $xb] = $span($ix0, $iy0, $ix1, $iy1, $ri, $y);
                        if ($xb >= $xa) {
                            imagecopy($cv, $ph, $xa, $y, $xa - $ix0, $y - $iy0, $xb - $xa + 1, 1);
                        }
                    }
                    imagedestroy($ph);
                } else {
                    // logo: latar putih, logo ditaruh di tengah sesuai rasio
                    $white = imagecolorallocate($cv, 255, 255, 255);
                    for ($y = $iy0; $y <= $iy1; $y++) {
                        [$xa, $xb] = $span($ix0, $iy0, $ix1, $iy1, $ri, $y);
                        imageline($cv, $xa, $y, $xb, $y, $white);
                    }
                    imagealphablending($cv, true);
                    imagecopyresampled($cv, $src,
                        $ix0 + (int) round($pad * $S), $iy0 + (int) round($pad * $S),
                        0, 0,
                        (int) round($iw * $S), (int) round($ih * $S),
                        $sw, $sh);
                    imagealphablending($cv, false);
                }

                // 3) perkecil 2x (anti-aliasing tepi) lalu jadikan data-URI PNG
                $fw = (int) round($W / 2); $fh = (int) round($H / 2);
                $out = imagecreatetruecolor($fw, $fh);
                imagealphablending($out, false);
                imagesavealpha($out, true);
                imagefill($out, 0, 0, imagecolorallocatealpha($out, 216, 169, 40, 127));
                imagecopyresampled($out, $cv, 0, 0, 0, 0, $fw, $fh, $W, $H);

                ob_start();
                imagepng($out);
                $framed = 'data:image/png;base64,' . base64_encode(ob_get_clean());

                imagedestroy($src); imagedestroy($cv); imagedestroy($out);
            }
        } catch (\Throwable $e) {
            $framed = null;
        }
    }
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
        .framed {
            position: absolute;
            left: {{ round($frameL, 2) }}pt;
            top: {{ round($frameT, 2) }}pt;
            width: {{ round($frameW, 2) }}pt;
            height: {{ round($frameH, 2) }}pt;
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
        @if (!empty($framed))
            {{-- Bingkai + foto sudah dirender presisi jadi 1 gambar --}}
            <img class="framed" src="{{ $framed }}" alt="">
        @elseif (!empty($profileImage))
            {{-- Fallback bila GD tidak tersedia --}}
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
