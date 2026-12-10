<?php

namespace App\Enums;

enum AttachmentType: string
{
    case FormulirGadai = 'fg_baru';
    case Ktp = 'ktp';
    case FotoJaminan = 'foto_jaminan';
    case HasilTaksiran = 'hasil_taksiran';
    case FotoTimbangan = 'foto_timbangan';
    case FormulirGadaiLama = 'fg_lama';
    case SbgLama = 'sbg_lama';
    case SuratPernyataan = 'surat_pernyataan';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::FormulirGadai => 'Formulir gadai (FG baru)',
            self::Ktp => 'Foto KTP nasabah',
            self::FotoJaminan => 'Foto barang jaminan',
            self::HasilTaksiran => 'Validasi Taksasi',
            self::FotoTimbangan => 'Foto timbangan',
            self::FormulirGadaiLama => 'Formulir gadai sebelumnya',
            self::SbgLama => 'Surat Bukti Gadai lama',
            self::SuratPernyataan => 'Surat Pernyataan Nasabah (Deviasi STLE)',
            self::Lainnya => 'Lainnya',
        };
    }

    public function isRequired(): bool
    {
        return in_array($this, self::required(), true);
    }

    /**
     * @return array<int, self>
     */
    public static function required(): array
    {
        return [self::FormulirGadai, self::Ktp, self::FotoJaminan, self::HasilTaksiran];
    }
}
