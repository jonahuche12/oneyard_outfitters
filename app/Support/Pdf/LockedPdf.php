<?php

namespace App\Support\Pdf;

use Barryvdh\DomPDF\PDF;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Password-locks a PDF. The password arrives by POST, is never flashed or stored, and cannot be recovered. */
class LockedPdf
{
    public static function reject(Request $request): ?RedirectResponse
    {
        $v = Validator::make($request->only(['pdf_password', 'pdf_password_confirmation']), [
            'pdf_password' => ['required', 'string', 'min:6', 'max:64', 'confirmed'],
        ], [
            'pdf_password.required' => 'Enter a password to lock the PDF.',
            'pdf_password.min' => 'The password must be at least 6 characters.',
            'pdf_password.confirmed' => 'The two passwords do not match.',
        ]);

        if ($v->passes()) {
            return null;
        }

        // Redirect without flashing input so the password is not kept in the session.
        return redirect()->back()->withErrors($v)->with('pdf_dialog', (string) $request->input('pdf_dialog'));
    }

    public static function download(PDF $pdf, string $password, string $filename): Response
    {
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $dompdf->getCanvas()->get_cpdf()->setEncryption($password, Str::random(32), ['print']);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
