<?php

namespace App\Enums;

/**
 * Jenis aktivitas pada log audit: CRUD (Create, Read, Update, Delete) ditambah masuk/keluar aplikasi.
 * Read ditampilkan sebagai VIEW (membuka menu atau halaman); nilai tersimpan tetap "read".
 */
enum AuditAction: string
{
    case Create = 'create';
    case Read = 'read';
    case Update = 'update';
    case Delete = 'delete';
    case Login = 'login';
    case Logout = 'logout';

    public function label(): string
    {
        return match ($this) {
            self::Create => 'CREATE',
            self::Read => 'VIEW',
            self::Update => 'UPDATE',
            self::Delete => 'DELETE',
            self::Login => 'LOGIN',
            self::Logout => 'LOGOUT',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Create => 'bg-emerald-50 text-emerald-700 ring-emerald-300',
            self::Read => 'bg-slate-50 text-slate-600 ring-slate-300',
            self::Update => 'bg-amber-50 text-amber-700 ring-amber-300',
            self::Delete => 'bg-red-50 text-red-700 ring-red-300',
            self::Login, self::Logout => 'bg-sky-50 text-sky-700 ring-sky-300',
        };
    }

    public static function forHttpMethod(string $method): self
    {
        return match (strtoupper($method)) {
            'GET', 'HEAD' => self::Read,
            'PUT', 'PATCH' => self::Update,
            'DELETE' => self::Delete,
            default => self::Create,
        };
    }
}
