<?php

namespace App\Modules\School\UserManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Return school users for API consumption (search supported).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $query = User::select('id', 'name', 'email');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Optional: exclude users who already have a staff profile
        if ($request->boolean('exclude_staff')) {
            $query->whereDoesntHave('staffProfile');
        }

        $users = $query->latest()
            ->orderBy('name')
            ->limit(50)
            ->get();

        return response()->json($users);
    }
}
