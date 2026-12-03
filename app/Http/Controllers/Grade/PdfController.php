<?php

namespace App\Http\Controllers\Grade;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Services\VerdictService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Hasil PDF A4 (dompdf). Hanya grade final, hanya pemiliknya.
 */
class PdfController extends Controller
{
    public function __invoke(Request $request, Grade $grade): HttpResponse
    {
        abort_unless($grade->user_id === $request->user()->id, 403);
        abort_unless($grade->status === 'final', 403);

        // snapshot ambang saat grading; fallback ke tabel hidup hanya untuk hasil yang
        // memang dinilai terhadap ambang (lihat VerdictService::displayThreshold)
        $pg = VerdictService::displayThreshold($grade);

        $pdf = Pdf::loadView('pdf.result', [
            'grade' => $grade,
            'pg' => $pg,
        ])->setPaper('a4');

        return $pdf->download("hasil-tryout-{$grade->id}.pdf");
    }
}
