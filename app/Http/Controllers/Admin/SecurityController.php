<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $hasSecret = filled($user->two_factor_secret);
        $hasConfirmed = $user->hasEnabledTwoFactorAuthentication();

        return inertia('Admin/Security/TwoFactor', [
            'has_secret' => $hasSecret,
            'has_confirmed' => $hasConfirmed,
            'qr_svg' => $hasSecret ? base64_encode($user->twoFactorQrCodeSvg()) : null,
            'recovery_codes' => $hasConfirmed ? $user->recoveryCodes() : [],
        ]);
    }
}
