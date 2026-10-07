<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AffiliateService;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function show(Request $request, AffiliateService $service)
    {
        $user = $request->user();
        $profile = $service->ensureEligibleProfile($user);

        if (! $profile) {
            return response()->json([
                'eligible' => false,
                'message' => 'Complete a purchase or activate a subscription to unlock Refer & Earn.',
            ]);
        }

        return response()->json([
            'eligible' => true,
            'referral_code' => $profile->referral_code,
            'referral_url' => url('/?aff='.$profile->referral_code),
            'commission_rate' => (float) $profile->commission_rate,
            'clicks' => $profile->clicks()->count(),
            'conversions' => $profile->conversions()->count(),
            'approved_reward' => (float) $profile->conversions()->where('status', 'approved')->sum('commission_amount'),
            'paid_reward' => (float) $profile->conversions()->where('status', 'paid')->sum('commission_amount'),
            'currency' => 'INR',
            'rules' => [
                'Rewards apply to eligible purchases made by a different customer.',
                'Reward rate is up to 20% of the eligible paid amount.',
                'Rewards are payable after the purchase clears refund/cancellation checks.',
            ],
        ]);
    }
}
