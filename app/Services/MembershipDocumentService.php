<?php
namespace App\Services;
use App\Models\IssuedMembershipDocument;
use App\Models\Membership;
use App\Models\MembershipDocumentSetting;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class MembershipDocumentService
{
    public function issue(Membership $membership, string $type): IssuedMembershipDocument
    {
        if (blank($membership->member_number)) {
            $year = now()->year;
            $membership->update(['member_number' => $this->nextMemberNumber($year)]);
            $membership->refresh();
        }
        $membership->loadMissing('user.memberProfile');
        if ($type === IssuedMembershipDocument::CARD && ! IssuedMembershipDocument::where(['membership_id' => $membership->id, 'type' => IssuedMembershipDocument::CERTIFICATE])->exists()) {
            $this->issue($membership, IssuedMembershipDocument::CERTIFICATE);
        }
        $existing = IssuedMembershipDocument::where(['membership_id' => $membership->id, 'type' => $type])->first();
        if ($existing) {
            if ($type === IssuedMembershipDocument::CERTIFICATE) {
                $this->refreshCertificate($existing, $membership->user->memberProfile);
            } elseif ($type === IssuedMembershipDocument::CARD) {
                $this->refreshCard($existing);
            }

            return $existing;
        }
        $setting = MembershipDocumentSetting::firstOrCreate(['type' => $type], ['title' => $type === IssuedMembershipDocument::CERTIFICATE ? 'SERTIFIKAT KEANGGOTAAN' : 'KARTU ANGGOTA', 'number_prefix' => $type === IssuedMembershipDocument::CERTIFICATE ? 'CERT/ASKI' : 'ASKI']);
        $profile = $membership->user->memberProfile;
        $year = now()->year;
        $prefix = $setting->number_prefix;
        $number = $prefix.'/'.$year.'/'.str_pad((string) (IssuedMembershipDocument::where('type', $type)->whereYear('issued_at', $year)->lockForUpdate()->count() + 1), 4, '0', STR_PAD_LEFT);
        $snapshot = ['name' => $membership->user->name, 'account_type' => $profile?->account_type, 'institution_name' => $profile?->institution_name, 'institution_structure' => $profile?->institution_structure, 'parent_institution_name' => $profile?->parent_institution_name, 'responsible_name' => $profile?->responsible_name, 'responsible_position' => $profile?->responsible_position, 'member_number' => $membership->member_number, 'period_start' => $membership->starts_at->toDateString(), 'period_end' => $membership->ends_at->toDateString(), 'issued_at' => now()->toDateString(), 'number' => $number, 'title' => $setting->title, 'background_color' => $setting->background_color, 'accent_color' => $setting->accent_color];
        $path = 'membership-documents/'.$membership->user_id.'/'.Str::slug($number).'.pdf';
        if ($type === IssuedMembershipDocument::CERTIFICATE) {
            $snapshot['public_token'] = bin2hex(random_bytes(32));
            $snapshot['profile_image_path'] = $this->retainProfileImage($profile, $membership->user_id, $number);
        } elseif ($type === IssuedMembershipDocument::CARD) {
            $certificate = IssuedMembershipDocument::where(['membership_id' => $membership->id, 'type' => IssuedMembershipDocument::CERTIFICATE])->firstOrFail();
            $snapshot['public_token'] = $certificate->snapshot['public_token'] ?? null;
            $snapshot['profile_image_path'] = $certificate->snapshot['profile_image_path'] ?? null;
        }
        $pdfContent = $type === IssuedMembershipDocument::CARD
            ? $this->renderCardPdf($snapshot)
            : $this->renderCertificatePdf($snapshot);
        Storage::disk('local')->put($path, $pdfContent);
        return IssuedMembershipDocument::create(['membership_id' => $membership->id, 'user_id' => $membership->user_id, 'type' => $type, 'number' => $number, 'file_path' => $path, 'snapshot' => $snapshot, 'issued_at' => now()]);
    }

    public function renderCardPdf(array $data): string
    {
        $data['background_color'] = $this->safeColor($data['background_color'] ?? null, '#0b6254');
        $data['accent_color'] = $this->safeColor($data['accent_color'] ?? null, '#d4a72c');
        $cardBackgroundPath = public_path('images/Card.png');
        abort_unless(is_file($cardBackgroundPath), 500, 'Template kartu anggota tidak ditemukan.');
        $cardBackground = $this->fileDataUri($cardBackgroundPath);
        $logoPath = public_path('images/logo-aski.png');
        $brandLogo = is_file($logoPath) ? $this->fileDataUri($logoPath) : null;

        abort_if(blank($data['public_token'] ?? null), 500, 'Token verifikasi kartu anggota tidak tersedia.');
        $verificationUrl = route('public.membership-cards.show', ['token' => $data['public_token']]);
        $verificationQr = app(InvoiceQrCode::class)->dataUri($verificationUrl, '#ffffff');
        $profileImagePath = $data['profile_image_path'] ?? null;
        $profileImage = $profileImagePath && Storage::disk('local')->exists($profileImagePath)
            ? $this->profileImageDataUri(Storage::disk('local')->path($profileImagePath), ($data['account_type'] ?? null) === 'individual')
            : null;

        $pdf = new Dompdf();
        $pdf->setPaper([0, 0, 288, 180]);
        $pdf->loadHtml(view('pdf.membership-card', ['data' => $data, 'cardBackground' => $cardBackground, 'brandLogo' => $brandLogo, 'verificationQr' => $verificationQr, 'profileImage' => $profileImage])->render());
        $pdf->render();

        return $pdf->output();
    }

    public function refreshCard(IssuedMembershipDocument $document): string
    {
        $certificate = IssuedMembershipDocument::query()
            ->where('membership_id', $document->membership_id)
            ->where('type', IssuedMembershipDocument::CERTIFICATE)
            ->first();

        if (! $certificate) {
            $membership = $document->membership()->with('user.memberProfile')->firstOrFail();
            $certificate = $this->issue($membership, IssuedMembershipDocument::CERTIFICATE);
        }

        if (blank(data_get($certificate->snapshot, 'public_token'))) {
            $this->refreshCertificate($certificate);
            $certificate->refresh();
        }

        $snapshot = $document->snapshot ?? [];
        $certificateSnapshot = $certificate->snapshot ?? [];
        $snapshot['public_token'] = $certificateSnapshot['public_token'] ?? null;
        $snapshot['profile_image_path'] = $certificateSnapshot['profile_image_path'] ?? null;

        $membership = $document->membership()->with('user.memberProfile')->first();
        $profile = $membership?->user?->memberProfile;
        if ($profile && $profile->account_type === ($snapshot['account_type'] ?? null)) {
            $snapshot['name'] = $membership->user->name;
            $snapshot['institution_name'] = $profile->institution_name;
            $snapshot['responsible_name'] = $profile->responsible_name;
            $snapshot['responsible_position'] = $profile->responsible_position;
            $currentProfileImage = $this->retainProfileImage($profile, $document->user_id, $document->number);
            if ($currentProfileImage) {
                $snapshot['profile_image_path'] = $currentProfileImage;
            }
        }

        if ($snapshot !== ($document->snapshot ?? [])) {
            $document->forceFill(['snapshot' => $snapshot])->save();
        }

        $pdf = $this->renderCardPdf($snapshot);
        Storage::disk('local')->put($document->file_path, $pdf);

        return $pdf;
    }

    public function renderCertificatePdf(array $data): string
    {
        $isInstitution = ($data['account_type'] ?? null) === 'institution';
        $backgroundPath = public_path('images/'.($isInstitution ? 'Lembaga.jpeg' : 'Individu.png'));
        abort_unless(is_file($backgroundPath), 500, 'Template sertifikat tidak ditemukan.');
        $background = $this->fileDataUri($backgroundPath);
        $token = $data['public_token'] ?? bin2hex(random_bytes(32));
        $verificationUrl = route('public.membership-certificates.show', ['token' => $token]);
        $profileImagePath = $data['profile_image_path'] ?? null;
        $profilePhoto = ! $isInstitution && $profileImagePath && Storage::disk('local')->exists($profileImagePath)
            ? $this->profileImageDataUri(Storage::disk('local')->path($profileImagePath), true)
            : null;
        $memberLogo = $isInstitution && $profileImagePath && Storage::disk('local')->exists($profileImagePath)
            ? $this->profileImageDataUri(Storage::disk('local')->path($profileImagePath), false)
            : null;
        $pdf = new Dompdf();
        // Custom point dimensions preserve each supplied background's aspect ratio.
        $pdf->setPaper($isInstitution ? [0, 0, 842, 589.4] : [0, 0, 576, 864]);
        $pdf->loadHtml(view('pdf.membership-certificate', [
            'data' => $data,
            'background' => $background,
            'profilePhoto' => $profilePhoto,
            'memberLogo' => $memberLogo,
            'verificationQr' => app(InvoiceQrCode::class)->dataUri($verificationUrl, $isInstitution ? '#E9E8E4' : '#FDF9F0'),
        ])->render());
        $pdf->render();

        return $pdf->output();
    }

    public function refreshCertificate(IssuedMembershipDocument $document, $profile = null): string
    {
        $snapshot = $document->snapshot ?? [];
        if (blank($snapshot['public_token'] ?? null)) {
            $snapshot['public_token'] = bin2hex(random_bytes(32));
        }

        if ($profile === null) {
            $profile = $document->user?->memberProfile;
        }
        if (($snapshot['account_type'] ?? null) === 'individual' && $profile?->account_type === 'individual') {
            $snapshot['name'] = $document->user?->name ?? $snapshot['name'] ?? '';
            $snapshot['institution_name'] = $profile->institution_name;
            $snapshot['profile_image_path'] = $this->retainProfileImage($profile, $document->user_id, $document->number);
        }

        $pdfContent = $this->renderCertificatePdf($snapshot);
        Storage::disk('local')->put($document->file_path, $pdfContent);
        if ($snapshot !== ($document->snapshot ?? [])) {
            $document->forceFill(['snapshot' => $snapshot])->save();
        }

        return $pdfContent;
    }

    private function retainProfileImage($profile, int $userId, string $number): ?string
    {
        $source = $profile?->avatar_path;
        if (blank($source) || ! Storage::disk('public')->exists($source)) {
            return null;
        }

        $contents = Storage::disk('public')->get($source);
        $image = @getimagesizefromstring($contents);
        $mime = $image['mime'] ?? null;
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        if ($extension === null) {
            return null;
        }

        $path = 'membership-documents/'.$userId.'/'.Str::slug($number).'-profile.'.$extension;
        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function fileDataUri(string $path): string
    {
        $mime = @mime_content_type($path) ?: 'application/octet-stream';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    private function profileImageDataUri(string $path, bool $crop): ?string
    {
        $contents = @file_get_contents($path);
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        if (! $source) {
            return null;
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $targetWidth = $crop ? 840 : 600;
        $targetHeight = $crop ? 1000 : 600;
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        if ($crop) {
            $sourceRatio = $sourceWidth / $sourceHeight;
            $targetRatio = $targetWidth / $targetHeight;
            if ($sourceRatio > $targetRatio) {
                $cropWidth = (int) round($sourceHeight * $targetRatio);
                $sourceX = (int) round(($sourceWidth - $cropWidth) / 2);
                $sourceY = 0;
            } else {
                $cropHeight = (int) round($sourceWidth / $targetRatio);
                $sourceX = 0;
                $sourceY = (int) round(($sourceHeight - $cropHeight) * 0.25);
            }
            imagecopyresampled($canvas, $source, 0, 0, $sourceX, $sourceY, $targetWidth, $targetHeight, $cropWidth ?? $sourceWidth, $cropHeight ?? $sourceHeight);
        } else {
            $scale = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
            $width = (int) round($sourceWidth * $scale);
            $height = (int) round($sourceHeight * $scale);
            imagecopyresampled($canvas, $source, (int) (($targetWidth - $width) / 2), (int) (($targetHeight - $height) / 2), 0, 0, $width, $height, $sourceWidth, $sourceHeight);
        }

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();
        imagedestroy($source);
        imagedestroy($canvas);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    private function safeColor(?string $color, string $fallback): string
    {
        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1
            ? $color
            : $fallback;
    }

    private function nextMemberNumber(int $year): string
    {
        $prefix = 'ASKI/'.$year.'/';
        $existingNumbers = Membership::query()
            ->where('member_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('member_number');

        $highestSequence = $existingNumbers
            ->map(function (string $number) use ($prefix): int {
                $suffix = substr($number, strlen($prefix));

                return ctype_digit($suffix) ? (int) $suffix : 0;
            })
            ->max() ?? 0;

        $sequence = $highestSequence + 1;
        do {
            $candidate = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Membership::query()->where('member_number', $candidate)->exists());

        return $candidate;
    }

    public function issueAll(Membership $membership): void { $this->issue($membership, IssuedMembershipDocument::CERTIFICATE); $this->issue($membership, IssuedMembershipDocument::CARD); }
}
