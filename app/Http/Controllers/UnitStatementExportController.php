<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Support\UnitStatement;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class UnitStatementExportController extends Controller
{
    public function pdf(Request $request, Unit $unit)
    {
        $unit->load('building');
        $statement = UnitStatement::build(
            $unit,
            $request->query('from') ?: null,
            $request->query('to') ?: null,
        );

        $html = view('exports.unit-statement', [
            'unit' => $unit,
            's' => $statement,
        ])->render();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'directionality' => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'tempDir' => $tempDir,
        ]);
        $mpdf->WriteHTML($html);

        $filename = 'statement-unit-'.$unit->number.'-'.now()->format('Ymd-His').'.pdf';

        return response($mpdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
