<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One recorded change: who did it, to which enrollment, and when.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $enrollment_id
 * @property string $event
 * @property string|null $old_value
 * @property string|null $new_value
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 */
#[Fillable([
    'user_id',
    'enrollment_id',
    'event',
    'old_value',
    'new_value',
    'meta',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const EVENT_STATUS_CHANGED = 'enrollment.status_changed';

    public const EVENT_SECTION_CLEARED = 'enrollment.section_cleared';

    public const EVENT_MEDICAL_DATA_VIEWED = 'enrollment.medical_data_viewed';

    /** A log entry is written once and never edited. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
