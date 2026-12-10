<?php

namespace App\Enums;

use App\Models\RoleDefinition;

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

    /**
     * Nama peran yang tampil di aplikasi: nama yang diatur Admin di Master Peranan, atau nama bawaan.
     */
    public function label(): string
    {
        return RoleDefinition::nameFor($this) ?? $this->defaultLabel();
    }

    public function defaultLabel(): string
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

    /**
     * Peran yang melihat kartu "Nomor SBG belum diisi" di Dashboard: Teller (Kasir), Penaksir, Kepala Cabang, Area Manager,
     * Area Operation Manager, User Pusat (Bisnis & Operasional), Internal Control & Audit, dan Administrator
     * (seluruh cabang). Direktur dan GM tidak melihatnya.
     */
    public function seesSbgReminder(): bool
    {
        return in_array($this, [
            self::Teller,
            self::Penaksir,
            self::KepalaCabang,
            self::AreaManager,
            self::AreaOperationManager,
            self::UserPusat,
            self::InternalAudit,
            self::Admin,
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
     * Ringkasan transaksi dan cakupan data peran ini, ditampilkan di Master Peranan.
     */
    public function behaviorSummary(): string
    {
        $transaction = match (true) {
            $this === self::Admin => 'Mengelola data master, pengguna, dan pengaturan.',
            $this->isBranchUser() => 'Membuat draf/pengajuan cabangnya.',
            $this->isApprover() => 'Menyetujui sesuai rute approval.',
            default => 'Tidak melakukan transaksi.',
        };

        return $transaction.' '.($this->seesAllBranches() ? 'Data seluruh perusahaan dan cabang.' : 'Data sesuai cakupan cabang/area/perusahaannya.');
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role) => [$role->value => $role->label()])->all();
    }
}
