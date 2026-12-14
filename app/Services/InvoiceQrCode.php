<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class InvoiceQrCode
{
    public function dataUri(string $url, string $backgroundColor = '#ffffff'): string
    {
        $path = $this->temporaryPngPath($url, $backgroundColor);

        try {
            return 'data:image/png;base64,'.base64_encode(file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function temporaryPngPath(string $url, string $backgroundColor = '#ffffff'): string
    {
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::M(), 'ISO-8859-1', null, false)->getMatrix();
        $moduleSize = 5;
        $quietZone = 4;
        $imageSize = ($matrix->getWidth() + 2 * $quietZone) * $moduleSize;
        $image = imagecreatetruecolor($imageSize, $imageSize);
        $backgroundColor = preg_match('/^#[0-9a-fA-F]{6}$/', $backgroundColor) === 1 ? substr($backgroundColor, 1) : 'ffffff';
        $background = imagecolorallocate(
            $image,
            hexdec(substr($backgroundColor, 0, 2)),
            hexdec(substr($backgroundColor, 2, 2)),
            hexdec(substr($backgroundColor, 4, 2))
        );
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $background);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) === 1) {
                    imagefilledrectangle(
                        $image,
                        ($x + $quietZone) * $moduleSize,
                        ($y + $quietZone) * $moduleSize,
                        ($x + $quietZone + 1) * $moduleSize - 1,
                        ($y + $quietZone + 1) * $moduleSize - 1,
                        $black
                    );
                }
            }
        }

        $path = storage_path('app/invoice-qr-'.bin2hex(random_bytes(8)).'.png');
        $written = imagepng($image, $path);
        imagedestroy($image);

        if (! $written) {
            throw new \RuntimeException('QR invoice gagal dibuat.');
        }

        return $path;
    }
}
