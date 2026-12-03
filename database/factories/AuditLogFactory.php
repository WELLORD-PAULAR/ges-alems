<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'enrollment_id' => Enrollment::factory(),
            'event' => AuditLog::EVENT_STATUS_CHANGED,
            'old_value' => VerificationStatus::Processing->value,
            'new_value' => VerificationStatus::Verified->value,
            'meta' => null,
        ];
    }
}
