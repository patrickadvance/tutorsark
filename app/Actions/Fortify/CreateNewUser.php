<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Models\Domain;
use App\Models\School;
use App\Enums\NotificationType;
use App\Enums\SchoolDivisionEnum;
use Illuminate\Validation\Rule;
use App\Events\SchoolRegistered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Notifications\SchoolUserNotification;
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
            if ($host !== $domain && \Illuminate\Support\Str::endsWith($host, '.'.$domain)) {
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
                    if (Domain::where('domain', $domain)->exists()) {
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

            // Owner details
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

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
            $school->run(function () use ($input, $school, &$schoolAdmin) {
                $schoolAdmin = User::create([
                    'name' => $input['name'],
                    'email' => $input['email'],
                    'password' => Hash::make($input['password']),
                    'email_verified_at' => now(),
                    'current_school_id' => $school->id,
                ]);

                // Store school admin ID in school data
                $school->update([
                    'school_admin_id' => $schoolAdmin->id,
                ]);
            });

            // Dispatch event for the new school registration
            SchoolRegistered::dispatch($school);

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
