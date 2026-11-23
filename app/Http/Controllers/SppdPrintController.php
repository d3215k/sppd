<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Models\Sppd;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SppdPrintController extends Controller
{
    /** @var array<int, string> */
    public const array ALLOWED_DOCUMENTS = [
        'all',
        'surat-perintah',
        'spd',
        'rincian-biaya',
        'rampung',
        'kwitansi',
        'daftar-pembayaran',
    ];

    public function __invoke(Request $request, Sppd $sppd, string $document = 'all'): View
    {
        if (! in_array($document, self::ALLOWED_DOCUMENTS, true)) {
            abort(404);
        }

        $sppd->load(['participants.employee', 'destination', 'classificationCode', 'budgetAccount']);

        $settings = SchoolSetting::current();

        $paper = $request->query('paper', $settings->default_paper_size);
        $paperSize = in_array($paper, ['f4', 'a4'], true) ? (string) $paper : 'f4';

        $showDigitalSignature = $request->has('ttd')
            ? $request->boolean('ttd')
            : $settings->show_digital_signature;

        return view('sppd.print.layout', [
            'sppd' => $sppd,
            'settings' => $settings,
            'document' => $document,
            'paperSize' => $paperSize,
            'showDigitalSignature' => $showDigitalSignature,
        ]);
    }
}
