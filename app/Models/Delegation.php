<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['from_user_id', 'to_user_id', 'starts_on', 'ends_on', 'reason', 'created_by'])]
class Delegation extends Model
{
    use RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * @param  Builder<Delegation>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $today = now()->toDateString();
        $query->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today);
    }
}
