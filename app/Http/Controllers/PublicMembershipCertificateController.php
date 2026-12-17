<?php

namespace App\Http\Controllers;

use App\Models\IssuedMembershipDocument;
use App\Services\MembershipDocumentService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicMembershipCertificateController extends Controller
{
    public function show(string $token): View
    {
        $document = $this->findCertificate($token);

        $snapshot = $document->snapshot ?? [];
        $startsAt = filled($snapshot['period_start'] ?? null) ? Carbon::parse($snapshot['period_start']) : null;
        $endsAt = filled($snapshot['period_end'] ?? null) ? Carbon::parse($snapshot['period_end']) : null;
        $now = now();
        $periodIsCurrent = $startsAt && $endsAt && $now->greaterThanOrEqualTo($startsAt->startOfDay()) && $now->lessThanOrEqualTo($endsAt->endOfDay());

        $isInstitution = ($snapshot['account_type'] ?? null) === 'institution';
        $profileImagePath = $snapshot['profile_image_path'] ?? null;
        $profileImageDisk = 'local';
        if (blank($profileImagePath)) {
            $profileImagePath = $document->user?->memberProfile?->avatar_path;
            $profileImageDisk = 'public';
        }
        $holderImage = $this->profileImageDataUri($profileImagePath, $profileImageDisk);
        $hasMembershipCard = IssuedMembershipDocument::query()
            ->where('membership_id', $document->membership_id)
            ->where('type', IssuedMembershipDocument::CARD)
            ->exists();

        return view('public.membership-certificate', [
            'document' => $document,
            'holderName' => ($snapshot['institution_name'] ?? null) ?: ($snapshot['name'] ?? '—'),
            'holderImage' => $holderImage,
            'holderImageAlt' => $isInstitution ? 'Logo institusi anggota' : 'Foto profil anggota',
            'isInstitution' => $isInstitution,
            'memberNumber' => $snapshot['member_number'] ?? $document->number,
            'issuedAt' => $snapshot['issued_at'] ?? $document->issued_at?->toDateString(),
            'periodStart' => $snapshot['period_start'] ?? null,
            'periodEnd' => $snapshot['period_end'] ?? null,
            'periodIsCurrent' => $periodIsCurrent,
            'isCardVerification' => request()->routeIs('public.membership-cards.show'),
            'cardDownloadUrl' => $hasMembershipCard ? route('public.membership-cards.download', ['token' => $token]) : null,
        ]);
    }

    public function download(string $token, MembershipDocumentService $documents): StreamedResponse
    {
        $document = $this->findCertificate($token);
        abort_unless($this->isSafeDocumentPath($document->file_path), 404);

        $pdf = $documents->refreshCertificate($document);
        $filename = (Str::slug(str_replace(['/', '\\'], '-', $document->number), '-') ?: 'sertifikat-keanggotaan').'.pdf';

        return response()->streamDownload(static function () use ($pdf) {
            echo $pdf;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    public function downloadCard(string $token, MembershipDocumentService $documents): StreamedResponse
    {
        $certificate = $this->findCertificate($token);
        $card = IssuedMembershipDocument::query()
            ->where('membership_id', $certificate->membership_id)
            ->where('type', IssuedMembershipDocument::CARD)
            ->firstOrFail();
        abort_unless($this->isSafeDocumentPath($card->file_path), 404);

        $pdf = $documents->refreshCard($card);
        $filename = (Str::slug(str_replace(['/', '\\'], '-', $card->number), '-') ?: 'kartu-anggota').'.pdf';

        return response()->streamDownload(static function () use ($pdf) {
            echo $pdf;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    private function findCertificate(string $token): IssuedMembershipDocument
    {
        return IssuedMembershipDocument::query()
            ->where('type', IssuedMembershipDocument::CERTIFICATE)
            ->where('snapshot->public_token', $token)
            ->firstOrFail();
    }

    private function isSafeDocumentPath(string $path): bool
    {
        return str_starts_with($path, 'membership-documents/')
            && ! str_contains($path, '..')
            && ! str_contains($path, "\\0");
    }

    private function profileImageDataUri(?string $path, string $disk): ?string
    {
        if (blank($path)
            || str_contains($path, '..')
            || str_contains($path, "\\0")
            || ($disk === 'local' && ! $this->isSafeDocumentPath($path))
            || ! Storage::disk($disk)->exists($path)) {
            return null;
        }

        $contents = Storage::disk($disk)->get($path);
        $imageInfo = @getimagesizefromstring($contents);
        $mime = $imageInfo['mime'] ?? null;
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
