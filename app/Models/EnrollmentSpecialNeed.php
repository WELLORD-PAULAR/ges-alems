<?php

namespace App\Models;

use Database\Factories\EnrollmentSpecialNeedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $enrollment_id
 * @property list<string>|null $diagnosis
 * @property string|null $diagnosis_others
 * @property list<string>|null $manifestations
 * @property string|null $manifestations_others
 * @property bool $has_pwd_id Derived: true whenever a PWD ID number is saved (legacy rows may be true with no number).
 * @property string|null $pwd_id_number
 */
#[Fillable([
    'enrollment_id',
    'legacy_key',
    'diagnosis',
    'diagnosis_others',
    'shpcd_subtype',
    'vi_subtype',
    'manifestations',
    'manifestations_others',
    'has_pwd_id',
    'pwd_id_number',
])]
class EnrollmentSpecialNeed extends Model
{
    /** @use HasFactory<EnrollmentSpecialNeedFactory> */
    use HasFactory;

    /**
     * Saving a PWD ID number is what says the learner has one, so the flag
     * follows the number instead of being asked separately. A row that never
     * touches the number (a legacy row with the flag and no number) keeps its flag.
     */
    protected static function booted(): void
    {
        static::saving(function (self $specialNeed): void {
            if (! $specialNeed->isDirty('pwd_id_number')) {
                return;
            }

            if ($specialNeed->pwd_id_number !== null) {
                $specialNeed->has_pwd_id = true;
            } elseif ($specialNeed->exists) {
                // Only clearing an existing number clears the flag. A new row
                // with no number keeps whatever flag it was given (legacy rows).
                $specialNeed->has_pwd_id = false;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diagnosis' => 'array',
            'manifestations' => 'array',
            'has_pwd_id' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
