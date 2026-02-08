<?php

namespace App\Modules\School\UserManagement\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateSchoolUser
{
    /**
     * Update an existing user with roles and permissions.
     *
     * @param User $user The user to update
     * @param array $data User data including name, email, password, roles, and permissions
     * @return User
     */
    public function handle(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            // Extract roles and permissions
            $roles = $data['roles'] ?? null;
            $permissions = $data['permissions'] ?? null;
            
            // Remove non-user fields before updating the user
            unset($data['roles'], $data['permissions'], $data['password_confirmation']);
            
            // Hash the password if provided
            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                // Remove password field if not provided
                unset($data['password']);
            }
            
            // Update the user
            $user->update($data);
            
            // Sync roles if provided
            if ($roles !== null) {
                $user->syncRoles($roles);
            }
            
            // Sync permissions if provided
            if ($permissions !== null) {
                $user->syncPermissions($permissions);
            }
            
            return $user->fresh(['roles', 'permissions']);
        });
    }
}
