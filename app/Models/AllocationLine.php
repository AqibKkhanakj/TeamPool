<?php

namespace App\Models;

use App\Exceptions\AllocationRunException;
use Database\Factories\AllocationLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $allocation_run_id
 * @property int $pool_member_id
 * @property int $amount_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['allocation_run_id', 'pool_member_id', 'amount_cents'])]
class AllocationLine extends Model
{
    /** @use HasFactory<AllocationLineFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw AllocationRunException::immutable();
        });

        static::deleting(function (): never {
            throw AllocationRunException::immutable();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AllocationRun, $this>
     */
    public function allocationRun(): BelongsTo
    {
        return $this->belongsTo(AllocationRun::class);
    }

    /**
     * @return BelongsTo<PoolMember, $this>
     */
    public function poolMember(): BelongsTo
    {
        return $this->belongsTo(PoolMember::class);
    }
}
