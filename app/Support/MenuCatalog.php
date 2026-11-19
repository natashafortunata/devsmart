<?php

namespace App\Support;

use App\Enums\Role;

/**
 * Daftar menu yang aksesnya diatur di Master Peranan (Tidak ada / Lihat / Ubah).
 *
 * Akses menu hanya mengatur apa yang dapat dibuka dan diubah. Transaksi (membuat, mengajukan,
 * menyetujui, menandatangani) tetap terikat pada peran, sehingga tidak dapat diberikan lewat tabel ini.
 */
class MenuCatalog
{
    public const NONE = 'none';

    public const VIEW = 'view';

    public const EDIT = 'edit';

    /**
     * @var array<string, array{label: string, group: string, levels: array<int, string>}>
     */
    public const MENUS = [
        'pengajuan' => ['label' => 'Pengajuan', 'group' => 'Operasional', 'levels' => [self::VIEW]],
        'persetujuan' => ['label' => 'Persetujuan', 'group' => 'Operasional', 'levels' => [self::VIEW]],
        'arsip' => ['label' => 'Arsip', 'group' => 'Operasional', 'levels' => [self::VIEW]],
        'perusahaan' => ['label' => 'Perusahaan', 'group' => 'Organisasi', 'levels' => [self::VIEW, self::EDIT]],
        'area' => ['label' => 'Area', 'group' => 'Organisasi', 'levels' => [self::VIEW, self::EDIT]],
        'cabang' => ['label' => 'Cabang', 'group' => 'Organisasi', 'levels' => [self::VIEW, self::EDIT]],
        'pengguna' => ['label' => 'Pengguna', 'group' => 'Organisasi', 'levels' => [self::VIEW, self::EDIT]],
        'produk' => ['label' => 'Produk Gadai', 'group' => 'Produk & jaminan', 'levels' => [self::VIEW, self::EDIT]],
        'kategori_jaminan' => ['label' => 'Kategori Barang Jaminan', 'group' => 'Produk & jaminan', 'levels' => [self::VIEW, self::EDIT]],
        'pinjaman' => ['label' => 'Master Pinjaman', 'group' => 'Master deviasi', 'levels' => [self::VIEW, self::EDIT]],
        'sewa' => ['label' => 'Master Sewa', 'group' => 'Master deviasi', 'levels' => [self::VIEW, self::EDIT]],
        'ltv' => ['label' => 'Master LTV', 'group' => 'Master deviasi', 'levels' => [self::VIEW, self::EDIT]],
        'biaya_admin' => ['label' => 'Master Biaya Administrasi', 'group' => 'Master deviasi', 'levels' => [self::VIEW, self::EDIT]],
        'stle' => ['label' => 'Master STLE', 'group' => 'Master deviasi', 'levels' => [self::VIEW, self::EDIT]],
        'delegasi' => ['label' => 'Delegasi', 'group' => 'Pengawasan', 'levels' => [self::VIEW, self::EDIT]],
        'log_audit' => ['label' => 'Log Audit', 'group' => 'Pengawasan', 'levels' => [self::VIEW]],
    ];

    /**
     * Akses minimum yang dibutuhkan peran untuk menjalankan transaksinya; tidak dapat dikurangi Admin.
     *
     * @return array<string, string>
     */
    public static function requiredFor(Role $role): array
    {
        return match (true) {
            $role->isBranchUser() => ['pengajuan' => self::VIEW, 'arsip' => self::VIEW],
            $role->isApprover() => ['pengajuan' => self::VIEW, 'persetujuan' => self::VIEW, 'arsip' => self::VIEW],
            default => [],
        };
    }

    /**
     * Peran yang aksesnya diatur lewat tabel (Admin selalu memiliki semua akses).
     *
     * @return array<int, Role>
     */
    public static function configurableRoles(): array
    {
        return array_values(array_filter(Role::cases(), fn (Role $role) => $role !== Role::Admin));
    }

    public static function levelLabel(string $level): string
    {
        return match ($level) {
            self::VIEW => 'Lihat',
            self::EDIT => 'Ubah',
            default => 'Tidak ada',
        };
    }

    public static function rank(string $level): int
    {
        return match ($level) {
            self::VIEW => 1,
            self::EDIT => 2,
            default => 0,
        };
    }
}
