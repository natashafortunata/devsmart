<?php

namespace App\Enums;

enum Role: string
{
    case Teller = 'teller';
    case Penaksir = 'penaksir';
    case KepalaCabang = 'kepala_cabang';
    case AreaManager = 'area_manager';
    case AreaOperationManager = 'area_operation_manager';
    case DirekturPt = 'direktur_pt';
    case GmSalesDistribution = 'gm_sd';
    case DirekturUtama = 'direktur_utama';
    case DirekturKeuangan = 'direktur_keuangan';
    case DirekturBisnisOperasional = 'direktur_bo';
    case UserPusat = 'user_pusat';
    case InternalAudit = 'internal_audit';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Teller => 'Teller',
            self::Penaksir => 'Penaksir',
            self::KepalaCabang => 'Kepala Cabang',
            self::AreaManager => 'Area Manager',
            self::AreaOperationManager => 'Area Operation Manager',
            self::DirekturPt => 'Direktur PT',
            self::GmSalesDistribution => 'GM Sales & Distribution',
            self::DirekturUtama => 'Direktur Utama',
            self::DirekturKeuangan => 'Direktur Keuangan',
            self::DirekturBisnisOperasional => 'Direktur Bisnis & Operasional',
            self::UserPusat => 'User Pusat',
            self::InternalAudit => 'Internal Control & Audit',
            self::Admin => 'Admin',
        };
    }

    /**
     * Urutan langkah approval peran ini: AM → Direktur PT → GM S&D → Direktur Utama (bersama Direktur Keuangan).
     */
    public function approvalSequence(): int
    {
        return match ($this) {
            self::AreaManager, self::AreaOperationManager => 1,
            self::DirekturPt => 2,
            self::GmSalesDistribution => 3,
            default => 4,
        };
    }

    /**
     * Lembar cetak tempat kolom persetujuan peran ini: lembar 1 (anak perusahaan) atau lembar 2 (Holding).
     */
    public function approvalSheet(): int
    {
        return in_array($this, [self::AreaManager, self::AreaOperationManager, self::DirekturPt], true) ? 1 : 2;
    }

    /**
     * Area Operation Manager setara Area Manager: level, lembar, dan cakupan data yang sama.
     * Sebagai pejabat alternatif, AOM menyetujui langkah Area Manager lewat delegasi.
     */
    public function isAreaLevel(): bool
    {
        return in_array($this, [self::AreaManager, self::AreaOperationManager], true);
    }

    /**
     * Peran yang selalu berstatus pejabat alternatif (hanya menerima pengajuan lewat delegasi).
     */
    public function isAlwaysAlternate(): bool
    {
        return $this === self::AreaOperationManager;
    }

    public function isBranchUser(): bool
    {
        return in_array($this, [self::Teller, self::Penaksir, self::KepalaCabang], true);
    }

    /**
     * Peran yang dapat menerima delegasi Kepala Cabang yang berhalangan hadir
     * (membuat, menandatangani, dan mengajukan pengajuan cabang tersebut).
     */
    public function canStandInForKepalaCabang(): bool
    {
        return in_array($this, [self::Penaksir, self::AreaManager, self::AreaOperationManager], true);
    }

    public function isApprover(): bool
    {
        return in_array($this, [
            self::AreaManager,
            self::AreaOperationManager,
            self::DirekturPt,
            self::GmSalesDistribution,
            self::DirekturUtama,
            self::DirekturKeuangan,
            self::DirekturBisnisOperasional,
        ], true);
    }

    public function seesAllBranches(): bool
    {
        return in_array($this, [
            self::Admin,
            self::UserPusat,
            self::InternalAudit,
            self::GmSalesDistribution,
            self::DirekturUtama,
            self::DirekturKeuangan,
            self::DirekturBisnisOperasional,
        ], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role) => [$role->value => $role->label()])->all();
    }
}
