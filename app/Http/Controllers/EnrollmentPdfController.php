<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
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
    ): Response {
        abort_unless(
            $request->user()?->isAdmin() || $request->user()?->isTeacher(),
            403,
        );

        $data = $adapter->adapt($enrollment);
        $filename = $generator->filename($data);
        $pdf = $generator->generate($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
