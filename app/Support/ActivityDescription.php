<?php

namespace App\Support;

use App\Models\ApprovalStep;
use App\Models\SubmissionAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

/**
 * Menyusun "Deskripsi Aktivitas" log audit dari route yang dibuka, mis. "Melihat detail Pengajuan: DEV/2611/C01011/001".
 */
class ActivityDescription
{
    /**
     * Nama menu/data per awalan nama route, untuk route CRUD standar (index, show, create, edit, store, update, destroy).
     *
     * @var array<string, string>
     */
    private const SUBJECTS = [
        'submissions' => 'Pengajuan',
        'approvals' => 'Persetujuan',
        'archive' => 'Arsip',
        'notifications' => 'Notifikasi',
        'master.companies' => 'Master Perusahaan',
        'master.areas' => 'Master Area',
        'master.branches' => 'Master Cabang',
        'master.users' => 'Master Pengguna',
        'master.products' => 'Master Produk Gadai',
        'master.categories' => 'Master Kategori Barang Jaminan',
        'master.deviation' => 'Master Deviasi',
        'master.admin-fees' => 'Master Biaya Administrasi',
        'master.stle' => 'Master STLE',
        'master.hps' => 'Master HPS',
        'master.delegations' => 'Delegasi',
        'master.roles' => 'Master Peranan',
        'master.audit' => 'Log Audit',
        'master.settings' => 'Pengaturan Sistem',
    ];

    /**
     * Deskripsi untuk route di luar pola CRUD standar.
     *
     * @var array<string, string>
     */
    private const SPECIFIC = [
        'dashboard' => 'Membuka Dashboard',
        'login.store' => 'Masuk ke aplikasi',
        'logout' => 'Keluar dari aplikasi',
        'submissions.create' => 'Membuka formulir pengajuan baru',
        'submissions.store' => 'Membuat pengajuan',
        'submissions.edit' => 'Membuka formulir ubah Pengajuan',
        'submissions.update' => 'Mengubah Pengajuan',
        'submissions.destroy' => 'Menghapus Pengajuan',
        'submissions.submit' => 'Mengajukan Pengajuan',
        'submissions.pdf' => 'Membuka PDF Pengajuan',
        'approvals.approve' => 'Menyetujui Pengajuan',
        'approvals.reject' => 'Menolak Pengajuan',
        'approvals.return' => 'Mengembalikan Pengajuan untuk revisi',
        'archive.export' => 'Mengunduh Excel Arsip',
        'master.hps.upload' => 'Mengunggah data Master HPS',
        'master.hps.template' => 'Mengunduh format upload Master HPS',
        'archive.download' => 'Mengunduh PDF final Arsip',
        'archive.sbg' => 'Mengisi nomor SBG Arsip',
        'archive.wet-signature' => 'Mengunggah tanda tangan basah Direktur PT',
        'archive.wet-signature.download' => 'Mengunduh tanda tangan basah Direktur PT',
        'attachments.show' => 'Membuka lampiran Pengajuan',
        'attachments.store' => 'Mengunggah lampiran Pengajuan',
        'attachments.destroy' => 'Menghapus lampiran Pengajuan',
        'notifications.open' => 'Membuka notifikasi',
        'notifications.read-all' => 'Menandai semua notifikasi sudah dibaca',
        'profile.edit' => 'Membuka menu Profil',
        'profile.update' => 'Mengubah nama di menu Profil',
        'profile.signature.edit' => 'Membuka menu Tanda Tangan',
        'profile.password.edit' => 'Membuka menu Kata Sandi',
        'profile.password' => 'Mengganti kata sandi',
        'profile.signature' => 'Mengunggah tanda tangan tersimpan',
        'master.users.unlock' => 'Membuka kunci akun Master Pengguna',
        'master.roles.permissions' => 'Mengubah hak akses menu Master Peranan',
        'master.roles.store' => 'Menambah peran di Master Peranan',
        'master.roles.update' => 'Mengubah peran di Master Peranan',
        'master.roles.destroy' => 'Menghapus peran di Master Peranan',
        'master.roles.positions.store' => 'Menambah jabatan wewenang Master Peranan',
        'master.roles.positions.update' => 'Mengubah jabatan wewenang Master Peranan',
        'master.roles.positions.destroy' => 'Menghapus jabatan wewenang Master Peranan',
        'master.audit.export' => 'Mengunduh Excel Log Audit',
        'master.settings.update' => 'Mengubah Pengaturan Sistem',
    ];

    public static function for(Request $request): string
    {
        $route = $request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        $description = self::SPECIFIC[$name] ?? self::fromConvention($name, $request) ?? $request->method().' /'.ltrim($request->path(), '/');
        $subject = $route instanceof Route ? self::subjectOf($route) : null;

        return Str::limit($subject ? "{$description}: {$subject}" : $description, 250);
    }

    private static function fromConvention(?string $name, Request $request): ?string
    {
        if ($name === null || ! str_contains($name, '.')) {
            return null;
        }

        $subject = self::SUBJECTS[Str::beforeLast($name, '.')] ?? null;

        if ($subject === null) {
            return null;
        }

        if (Str::beforeLast($name, '.') === 'master.deviation') {
            $subject = MenuCatalog::MENUS[(string) $request->route('type')]['label'] ?? $subject;
        }

        return match (Str::afterLast($name, '.')) {
            'index' => 'Membuka menu '.$subject,
            'show' => 'Melihat detail '.$subject,
            'create' => 'Membuka formulir tambah '.$subject,
            'edit' => 'Membuka formulir ubah '.$subject,
            'store' => 'Menambah data '.$subject,
            'update' => 'Mengubah data '.$subject,
            'destroy' => 'Menghapus data '.$subject,
            default => null,
        };
    }

    /**
     * Nama singkat data yang dibuka/diubah dari parameter route, mis. nomor memo atau username.
     */
    private static function subjectOf(Route $route): ?string
    {
        foreach ($route->parameters() as $parameter) {
            if (! $parameter instanceof Model) {
                continue;
            }

            if ($parameter instanceof ApprovalStep || $parameter instanceof SubmissionAttachment) {
                $parameter = $parameter->submission ?? $parameter;
            }

            foreach (['number', 'username', 'name', 'code'] as $attribute) {
                if (filled($parameter->getAttribute($attribute))) {
                    return (string) $parameter->getAttribute($attribute);
                }
            }

            return '#'.$parameter->getKey();
        }

        return null;
    }
}
