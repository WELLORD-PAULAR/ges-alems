<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentAccess;
use App\Services\EnrollmentMedicalDataAudit;
use App\Services\EnrollmentPdfDataAdapter;
use App\Services\EnrollmentPdfGenerator;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnrollmentPdfController extends Controller
{
    public function download(
        Request $request,
        Enrollment $enrollment,
        EnrollmentPdfDataAdapter $adapter,
        EnrollmentPdfGenerator $generator,
        EnrollmentMedicalDataAudit $medicalDataAudit,
        EnrollmentAccess $enrollmentAccess,
    ): Response {
        $user = $request->user();
        abort_unless(
            $user instanceof User
                && ($user->isAdmin() || ($user->isTeacher() && $enrollmentAccess->canView($user, $enrollment))),
            403,
        );

        $medicalDataAudit->recordView($user, $enrollment, 'enrollments.pdf');
        $data = $adapter->adapt($enrollment);
        $filename = $generator->filename($data);
        $pdf = $generator->generate($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
