<?php

namespace App\Http\Controllers;

use App\Services\QrCodeService;
use Illuminate\View\View;

class QrPortalController extends Controller
{
    public function codes(QrCodeService $qrCodeService): View
    {
        $foodUrl = route('qr.food');
        $medsUrl = route('qr.meds');

        return view('admin.qr-codes', [
            'foodUrl' => $foodUrl,
            'medsUrl' => $medsUrl,
            'foodQrSvg' => $qrCodeService->svg($foodUrl, 8),
            'medsQrSvg' => $qrCodeService->svg($medsUrl, 8),
        ]);
    }
}

