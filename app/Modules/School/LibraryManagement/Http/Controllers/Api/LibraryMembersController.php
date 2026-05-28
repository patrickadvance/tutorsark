<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryMembersController extends Controller
{
    public function __invoke(Request $request, Library $library): JsonResponse
    {
        $query = LibraryMember::with('user:id,name,email')
            ->where('library_id', $library->id)
            ->where('status', 'active');

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('membership_number', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $members = $query->orderBy('id')->limit(30)->get(['id', 'membership_number', 'member_type', 'user_id']);

        return response()->json($members->map(fn ($m) => [
            'id'                => $m->id,
            'membership_number' => $m->membership_number,
            'member_type'       => $m->member_type,
            'user'              => $m->user ? [
                'name'  => $m->user->name,
                'email' => $m->user->email,
            ] : null,
        ]));
    }
}
