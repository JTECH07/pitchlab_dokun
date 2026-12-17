<?php

namespace App\Http\Middleware;

use App\Models\PartnerProfile;
use App\Models\PartnerReferralVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CapturePartnerReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->query('ref');

        if (is_string($code) && $code !== '') {
            $partner = PartnerProfile::where('referral_code', strtoupper($code))
                ->where('is_active', true)
                ->first();

            if ($partner) {
                session(['partner_ref_id' => $partner->id]);
                $sessionKey = 'partner_ref_logged_' . $partner->id;

                if (! $request->session()->has($sessionKey)) {
                    PartnerReferralVisit::create([
                        'partner_id' => $partner->id,
                        'path' => $request->path(),
                        'ip' => $request->ip(),
                        'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    ]);

                    $request->session()->put($sessionKey, true);
                }
            }
        }

        return $next($request);
    }
}
