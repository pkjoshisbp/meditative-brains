<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** PayPal Subscriptions API support; deliberately separate from one-time Orders API. */
class PayPalRecurringPlanService
{
    private function baseUrl(): string
    {
        return config('paypal.mode') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function token(): string
    {
        $response = Http::withBasicAuth(config('paypal.client_id'), config('paypal.client_secret'))
            ->asForm()->post($this->baseUrl().'/v1/oauth2/token', ['grant_type'=>'client_credentials']);
        if (!$response->successful() || !$response->json('access_token')) {
            throw new RuntimeException('PayPal authentication failed: '.$response->status());
        }
        return $response->json('access_token');
    }

    public function planPayload(SubscriptionPlan $plan, string $interval, string $paypalProductId): array
    {
        if ($plan->slug !== 'premium-all-access' || !in_array($interval, ['monthly','yearly'], true)) {
            throw new RuntimeException('Unsupported recurring plan');
        }
        $money = fn(float $price)=>['currency_code'=>'USD','value'=>number_format($price,2,'.','')];
        $cycle = fn(string $period,int $count,string $tenure,int $sequence,int $total,float $price)=>[
            'frequency'=>['interval_unit'=>$period,'interval_count'=>$count],
            'tenure_type'=>$tenure,'sequence'=>$sequence,'total_cycles'=>$total,
            'pricing_scheme'=>['fixed_price'=>$money($price)],
        ];
        $cycles = $interval==='yearly'
            ? [$cycle('YEAR',1,'REGULAR',1,0,(float)$plan->yearly_price)]
            : [
                $cycle('MONTH',2,'TRIAL',1,1,round((float)$plan->price*2,2)),
                $cycle('MONTH',1,'REGULAR',2,0,(float)$plan->price),
            ];
        return [
            'product_id'=>$paypalProductId,
            'name'=>$interval==='monthly'?'Mental Fitness Monthly (2-month initial term)':'Mental Fitness Annual',
            'description'=>$interval==='monthly'?'$19.98 for the first two months; then $9.99 monthly until cancelled.':'$99 yearly until cancelled.',
            'status'=>'ACTIVE', 'billing_cycles'=>$cycles,
            'payment_preferences'=>['auto_bill_outstanding'=>true,'setup_fee_failure_action'=>'CANCEL','payment_failure_threshold'=>2],
        ];
    }

    public function createPlan(SubscriptionPlan $plan,string $interval,string $paypalProductId): array
    {
        $response=Http::withToken($this->token())->post($this->baseUrl().'/v1/billing/plans', $this->planPayload($plan,$interval,$paypalProductId));
        if (!$response->successful() || !$response->json('id')) throw new RuntimeException('PayPal plan creation failed: '.$response->status().' '.$response->body());
        return $response->json();
    }

    public function createSubscription(string $paypalPlanId,string $returnUrl,string $cancelUrl,string $externalId): array
    {
        $response=Http::withToken($this->token())->post($this->baseUrl().'/v1/billing/subscriptions', [
            'plan_id'=>$paypalPlanId,'custom_id'=>$externalId,
            'application_context'=>['brand_name'=>'Mental Fitness','user_action'=>'SUBSCRIBE_NOW','return_url'=>$returnUrl,'cancel_url'=>$cancelUrl],
        ]);
        if (!$response->successful() || !$response->json('id')) throw new RuntimeException('PayPal subscription creation failed: '.$response->status());
        return $response->json();
    }

    public function getSubscription(string $paypalSubscriptionId): array
    {
        $response=Http::withToken($this->token())->get($this->baseUrl().'/v1/billing/subscriptions/'.rawurlencode($paypalSubscriptionId));
        if (!$response->successful()) throw new RuntimeException('PayPal subscription fetch failed: '.$response->status());
        return $response->json();
    }

    public function cancel(string $paypalSubscriptionId): void
    {
        $response=Http::withToken($this->token())->post($this->baseUrl().'/v1/billing/subscriptions/'.rawurlencode($paypalSubscriptionId).'/cancel', ['reason'=>'Subscriber requested cancellation']);
        if (!$response->successful()) throw new RuntimeException('PayPal cancellation failed: '.$response->status());
    }
}
