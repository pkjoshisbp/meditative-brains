<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TrialEvent;
use App\Services\AccessControlService;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/my-account';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
            'website'     => ['max:0'],
            'math_answer' => ['required', 'numeric', function ($attribute, $value, $fail) {
                if ((int) $value !== (int) session('register_math_ans')) {
                    $fail('Incorrect answer to the math question.');
                }
                session()->forget('register_math_ans');
            }],
        ], [
            'website.max' => 'Spam detected.',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        // Free 30-day launch offer: grant once, on verified form registration only.
        // No card, no recurring payment, and no change to existing paid memberships.
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $plan = SubscriptionPlan::where('slug', 'premium-all-access')->where('is_active', true)->firstOrFail();
            $start = now();
            $end = $start->copy()->addDays(30);
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'plan_type' => $plan->slug,
                'price' => 0,
                'status' => 'active',
                'starts_at' => $start,
                'ends_at' => $end,
                'auto_renew' => false,
                'is_trial' => true,
                'payment_method' => 'free_trial',
            ]);
            app(AccessControlService::class)->grantSubscriptionAccess($user, $plan, $end, (string) $subscription->id);
            TrialEvent::create([
                'user_id' => $user->id,
                'event_type' => 'started',
                'plan_type' => $plan->slug,
                'meta' => ['ends_at' => $end->toIso8601String(), 'source' => 'website_registration'],
            ]);
            return $user;
        });
    }
}
