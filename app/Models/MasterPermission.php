<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Peran yang boleh mengubah master deviasi. Admin selalu boleh.
 */
#[Fillable(['master', 'role'])]
class MasterPermission extends Model
{
    /**
     * @var array<string, string>
     */
    public const MASTERS = [
        'pinjaman' => 'Master Pinjaman',
        'sewa' => 'Master Sewa',
        'ltv' => 'Master LTV',
        'stle' => 'Master STLE',
    ];
}
