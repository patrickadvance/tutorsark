<?php

namespace App\Actions\Fortify;

use App\Enums\BillingCycle;
use App\Enums\NotificationType;
use App\Enums\SchoolDivisionEnum;
use App\Enums\SubscriptionStatus;
use App\Events\SchoolRegistered;
use App\Models\Domain;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Notifications\SchoolUserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Block registration from school domains
        $host = request()->getHost();

        foreach (config('tenancy.central_domains') as $domain) {
            if ($host !== $domain && Str::endsWith($host, '.'.$domain)) {
                abort(403, 'Registration is not available on school domains.');
            }
        }

        $domain = strtolower($input['subdomain'] ?? '').'.'.config('app.domain', 'localhost');

        Validator::make($input, [
            // School details
            'school_name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required',
                'string',
                'lowercase',
                'alpha_dash',
                'min:3',
                'max:63',
                function ($attribute, $value, $fail) use ($domain) {
                    $q = Domain::query();
                    if ($q->where('domain', '=', $domain)->exists()) {
                        $fail('This subdomain is already taken.');
                    }
                },
            ],
            'school_phone'   => ['required', 'string', 'max:20'],
            'school_email'   => ['required', 'string', 'email', 'max:255'],
            'school_address' => ['required', 'string', 'max:500'],
            'school_motto'   => ['nullable', 'string', 'max:255'],
            'school_divisions'   => ['required', 'array', 'min:1'],
            'school_divisions.*' => ['required', Rule::in(array_column(SchoolDivisionEnum::cases(), 'value'))],

            // Plan selection
            'plan_slug'     => ['nullable', 'string', 'exists:plans,slug'],
            'billing_cycle' => ['nullable', 'string', Rule::in(array_column(BillingCycle::cases(), 'value'))],

            // Owner details
            'name' => ['required_if:email_exists,false', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => filter_var($input['email_exists'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ? ['required', 'string']
                : $this->passwordRules(),
        ])->validate();

        // When email already belongs to an existing account, verify the password
        // is correct before allowing them to register a new school under that identity.
        $emailExists = filter_var($input['email_exists'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($emailExists) {
            $existingCheck = User::withoutGlobalScopes()->where('email', $input['email'])->first();
            if (! $existingCheck || ! Hash::check($input['password'], $existingCheck->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'password' => ['The password you entered does not match our records.'],
                ]);
            }
        }

        return DB::transaction(function () use ($input, $domain) {
            // Create the school (tenant)
            $school = School::create([
                'name'         => $input['school_name'],
                'phone'        => $input['school_phone'],
                'email'        => $input['school_email'],
                'address'      => $input['school_address'],
                'motto'        => $input['school_motto'] ?? null,
                'school_divisions' => $input['school_divisions'],
            ]);

            // Create and attach the domain
            $school->domains()->create([
                'domain' => $domain,
            ]);

            // Create school-admin user within tenant context
            $schoolAdmin = null;

            // We need to create the school first to get its ID for the user association.
            $school->run(function () use ($input, $school, &$schoolAdmin) {
                // Check if a user with the same email already exists (could be from another school)
                $existingUser = User::withoutGlobalScopes()->where('email', $input['email'])->first();

                if ($existingUser) {
                    // Update current_school_id for existing user
                    $existingUser->update(['current_school_id' => $school->id]);
                    // If a user with the same email exists, associate them with the new school
                    $schoolAdmin = $existingUser;
                } else {
                    // Create a new user and associate with the school
                    $schoolAdmin = User::create([
                        'name'              => $input['name'],
                        'email'             => $input['email'],
                        'password'          => Hash::make($input['password']),
                        // email_verified_at intentionally omitted — user must verify via email
                        'current_school_id' => $school->id,
                    ]);
                }

                // Attach the user to the school with the 'school_admin' role
                $schoolAdmin->schools()->attach($school->id);

                // Store school admin ID in school data
                $school->update([
                    'school_admin_id' => $schoolAdmin->id,
                ]);
            });

            // Dispatch event for the new school registration
            SchoolRegistered::dispatch($school);

            // Create a trial subscription if a plan was selected
            if (!empty($input['plan_slug'])) {
                $planQuery = Plan::query();
                $plan = $planQuery->where('slug', '=', $input['plan_slug'])->first();
                if ($plan) {
                    $billingCycle = BillingCycle::tryFrom($input['billing_cycle'] ?? 'monthly') ?? BillingCycle::MONTHLY;
                    $trialEndsAt  = now()->addDays($plan->trial_days);
                    $school->subscriptions()->create([
                        'plan_id'       => $plan->id,
                        'status'        => SubscriptionStatus::TRIAL,
                        'billing_cycle' => $billingCycle,
                        'amount'        => $plan->priceFor($billingCycle),
                        'currency'      => $plan->currency,
                        'trial_ends_at' => $trialEndsAt,
                        'starts_at'     => now(),
                        'ends_at'       => $trialEndsAt,
                    ]);
                }
            }

            // Send notification to the super-admin about successful registration
            optional($schoolAdmin)->notify(new SchoolUserNotification(
                title: 'Welcome to TutorsArk!',
                message: "Your school '{$school->name}' has been successfully registered. Start exploring your dashboard!",
                type: NotificationType::SUCCESS,
                actionUrl: URL::to('https://'.$school->domains->first()->domain.'/dashboard'),
                additionalData: [
                    'school_id' => $school->id,
                    'school_name' => $school->name,
                ]
            ));

            // Return the super-admin user for authentication
            return $schoolAdmin;
        });
    }
}
