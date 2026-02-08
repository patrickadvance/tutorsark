<?php

namespace App\Http\Controllers\School\Api;

use App\Models\User;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;

class ProfileController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(User $user, ProfileRequest $request): JsonResponse
    {
        if ($user->profile) {
            $user->profile->update($request->validated());
            $profile = $user->profile;
        } else {
            $profile = $user->profile()->create($request->validated());
        }

        return response()->json($profile, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user, Profile $profile): JsonResponse
    {
        $this->authorize('view', $profile);

        return response()->json($profile);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProfileRequest $request, User $user, Profile $profile): JsonResponse
    {
        $this->authorize('update', $profile);

        $profile->update($request->validated());

        return response()->json($profile);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user, Profile $profile): JsonResponse
    {
        $this->authorize('delete', $profile);

        $profile->delete();

        return response()->json([
            'message' => 'Profile deleted successfully.',
        ]);
    }
}
