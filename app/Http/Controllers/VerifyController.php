<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\Setting;

/**
 * RX-20: public page opened by scanning the QR code on a printed prescription.
 * Shows only what a pharmacist needs to confirm it is genuine; the patient's
 * name is partly hidden and no phone number or address is shown.
 */
class VerifyController extends Controller
{
    public function __invoke(string $token)
    {
        abort_unless(Setting::get('qr_verify_enabled', '1') === '1', 404);

        $rx = Prescription::with('patient', 'doctor.doctorProfile', 'medicines')
            ->where('qr_token', $token)->first();

        return response()->view('verify', [
            'rx'    => $rx && $rx->isFinal() ? $rx : null,
            'draft' => $rx && $rx->isDraft(),
        ], $rx ? 200 : 404);
    }

    public static function maskName(string $name): string
    {
        return collect(preg_split('/\s+/u', trim($name)))
            ->map(fn ($part) => mb_substr($part, 0, 1) . str_repeat('*', max(mb_strlen($part) - 1, 0)))
            ->implode(' ');
    }
}
