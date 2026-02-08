<?php

namespace App\Modules\School\UserManagement\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Modules\School\UserManagement\Notifications\UserCreatedNotification;

class CreateSchoolUser
{
    /**
     * Create a new user with roles and permissions.
     *
     * @param array $data User data including name, email, password, roles, and permissions
     * @return User
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            // Extract roles and permissions
            $roles = $data['roles'] ?? [];
            $permissions = $data['permissions'] ?? [];
            $plainPassword = $data['password'];
            
            // Remove non-user fields before creating the user
            unset($data['roles'], $data['permissions'], $data['password_confirmation']);
            
            // Hash the password
            $data['password'] = Hash::make($plainPassword);
            
            // Create the user
            $user = User::create($data);
            
            // Assign roles if provided
            if (!empty($roles)) {
                $user->syncRoles($roles);
            }
            
            // Assign permissions if provided
            if (!empty($permissions)) {
                $user->syncPermissions($permissions);
            }

            // Send welcome email notification
            $user->notify(new UserCreatedNotification($plainPassword));
            
            return $user;
        });
    }
}
