<?php

namespace App\Models;

use App\Exceptions\AllocationRunException;
use Database\Factories\AllocationRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pool_id
 * @property int $created_by
 * @property int|null $supersedes_id
 * @property int $total_cents
 * @property array<string, mixed> $input_snapshot
 * @property string|null $reason
 * @property Carbon|null $created_at
 */
#[Fillable(['pool_id', 'created_by', 'supersedes_id', 'total_cents', 'input_snapshot', 'reason'])]
class AllocationRun extends Model
{
    /** @use HasFactory<AllocationRunFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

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
            'total_cents' => 'integer',
            'input_snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pool, $this>
     */
    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<AllocationRun, $this>
     */
    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    /**
     * @return HasOne<AllocationRun, $this>
     */
    public function supersededBy(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    /**
     * @return HasMany<AllocationLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(AllocationLine::class);
    }

    public function isSuperseded(): bool
    {
        return $this->supersededBy()->exists();
    }
}
