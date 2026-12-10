<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Company;
use App\Models\Submission;
use App\Models\User;
use App\Services\SignatureService;

/**
 * Bentuk data yang sama untuk semua halaman React: status pengajuan, logo perusahaan, popup Nomor SBG,
 * dan tanda tangan tersimpan.
 */
class InertiaProps
{
    /**
     * @return array{value: string, label: string, classes: string}|null
     */
    public static function status(?SubmissionStatus $status): ?array
    {
        return $status === null ? null : [
            'value' => $status->value,
            'label' => $status->label(),
            'classes' => $status->badgeClasses(),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function statusOptions(): array
    {
        return collect(SubmissionStatus::cases())->map(fn (SubmissionStatus $status) => ['value' => $status->value, 'label' => $status->label()])->all();
    }

    /**
     * @return array{id: int, code: string, name: string, logoUrl: string|null, logoColor: string|null}|null
     */
    public static function company(?Company $company): ?array
    {
        return $company === null ? null : [
            'id' => $company->id,
            'code' => $company->code,
            'name' => $company->name,
            'logoUrl' => $company->logo_path ? $company->logoUrl() : null,
            'logoColor' => $company->logo_color,
        ];
    }

    /**
     * Data pembuka popup Isi Nomor SBG untuk satu pengajuan.
     *
     * @return array{action: string, number: string|null, current: string|null, detail: string}
     */
    public static function sbg(Submission $submission, bool $withDetail = true): array
    {
        return [
            'action' => route('archive.sbg', $submission),
            'number' => $submission->number,
            'current' => $submission->sbg_number,
            'detail' => $withDetail ? route('submissions.show', $submission) : '',
        ];
    }

    /**
     * Tanda tangan tersimpan pengguna untuk dialog tanda tangan (pengajuan dan persetujuan).
     *
     * @return array{stored: string|null, missingMessage: string, editUrl: string}
     */
    public static function signature(User $user): array
    {
        return [
            'stored' => app(SignatureService::class)->userSignatureDataUri($user),
            'missingMessage' => SignatureService::missingStoredSignatureMessage(),
            'editUrl' => route('profile.signature.edit'),
        ];
    }
}
