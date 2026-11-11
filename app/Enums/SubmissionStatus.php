<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Draf = 'draf';
    case MenungguApproval = 'menunggu_approval';
    case PerluRevisi = 'perlu_revisi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::MenungguApproval => 'Menunggu Approval',
            self::PerluRevisi => 'Perlu Revisi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Tailwind classes for the status badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draf => 'bg-slate-100 text-slate-700 ring-slate-300',
            self::MenungguApproval => 'bg-amber-50 text-amber-800 ring-amber-300',
            self::PerluRevisi => 'bg-orange-50 text-orange-800 ring-orange-300',
            self::Disetujui => 'bg-emerald-50 text-emerald-800 ring-emerald-300',
            self::Ditolak => 'bg-rose-50 text-rose-800 ring-rose-300',
            self::Dibatalkan => 'bg-slate-100 text-slate-500 ring-slate-300',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Disetujui, self::Ditolak, self::Dibatalkan], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draf, self::PerluRevisi], true);
    }
}
