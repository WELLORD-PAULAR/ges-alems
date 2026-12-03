<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\User;

class EnrollmentMedicalDataAudit
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function recordView(
        User $user,
        ?Enrollment $enrollment,
        string $accessPoint,
        array $metadata = [],
    ): void {
        AuditLog::create([
            'user_id' => $user->getKey(),
            'enrollment_id' => $enrollment?->getKey(),
            'event' => AuditLog::EVENT_MEDICAL_DATA_VIEWED,
            'meta' => [
                'actor' => ['name' => $user->name],
                'access_point' => $accessPoint,
            ] + $metadata,
        ]);
    }
}
