<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class CertificateController extends Controller
{
    /**
     * Certificates held by the signed in student.
     */
    public function index()
    {
        $certificates = Certificate::with('course.instructor')
            ->where('student_id', Auth::id())
            ->latest('issued_at')
            ->get();

        return view('certificates.index', compact('certificates'));
    }

    /**
     * Download the certificate as a PDF.
     */
    public function download(Certificate $certificate)
    {
        $user = Auth::user();

        abort_unless(
            $certificate->student_id === $user->id || $user->role === 'admin',
            403
        );

        $certificate->load(['student', 'course.instructor']);

        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4-L',
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'tempDir'       => $tempDir,
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont   = true;
        $mpdf->SetDirectionality('rtl');

        $html = view('certificates.pdf', [
            'certificate' => $certificate,
            'verifyUrl'   => route('certificates.verify', $certificate->reference),
        ])->render();

        $mpdf->WriteHTML($html);

        $fileName = 'certificate-' . $certificate->reference . '.pdf';

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Public verification page, reachable from the printed reference.
     */
    public function verify(string $reference)
    {
        $certificate = Certificate::with(['student', 'course'])
            ->where('reference', $reference)
            ->first();

        return view('certificates.verify', compact('certificate', 'reference'));
    }
}
