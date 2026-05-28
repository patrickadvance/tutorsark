<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\CreateLibraryMember;
use App\Modules\School\LibraryManagement\Actions\UpdateLibraryMember;
use App\Modules\School\LibraryManagement\Enums\LibraryMemberStatus;
use App\Modules\School\LibraryManagement\Enums\LibraryMemberType;
use App\Modules\School\LibraryManagement\Http\Requests\StoreLibraryMemberRequest;
use App\Modules\School\LibraryManagement\Http\Requests\UpdateLibraryMemberRequest;
use App\Modules\School\LibraryManagement\Models\Library;
use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LibraryMemberController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LibraryMember::class);

        $query = LibraryMember::with(['user:id,name,email', 'library:id,name']);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('membership_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('member_type') && $request->member_type !== 'all') {
            $query->where('member_type', (string) $request->string('member_type'));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        if ($request->filled('library') && $request->library !== 'all') {
            $query->where('library_id', (int) $request->integer('library'));
        }

        $members = $query->latest('id')->paginate(20)->withQueryString();

        $libraries = Library::orderBy('name')->get(['id', 'uuid', 'name']);

        return Inertia::render('school/modules/library-management/members/Index', [
            'members'     => $members,
            'memberTypes' => LibraryMemberType::options(),
            'statuses'    => LibraryMemberStatus::options(),
            'libraries'   => $libraries,
            'filters'     => $request->only(['search', 'member_type', 'status', 'library']),
        ]);
    }

    public function libraryIndex(Request $request, Library $library): Response
    {
        $this->authorize('viewAny', LibraryMember::class);

        $query = LibraryMember::with('user:id,name,email')
            ->where('library_id', $library->id);

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('membership_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('member_type') && $request->member_type !== 'all') {
            $query->where('member_type', (string) $request->string('member_type'));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', (string) $request->string('status'));
        }

        $members = $query->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('school/modules/library-management/members/Index', [
            'library'     => $library,
            'members'     => $members,
            'memberTypes' => LibraryMemberType::options(),
            'statuses'    => LibraryMemberStatus::options(),
            'filters'     => $request->only(['search', 'member_type', 'status']),
        ]);
    }

    public function store(StoreLibraryMemberRequest $request, Library $library, CreateLibraryMember $action): RedirectResponse
    {
        $this->authorize('create', LibraryMember::class);

        $data = $request->validated();
        $data['library_id'] = $library->id;

        $action->handle($data);

        return redirect()->back()->with('success', 'Library member registered successfully.');
    }

    public function show(LibraryMember $member): Response
    {
        $this->authorize('view', $member);

        $member->load([
            'user:id,name,email',
            'library:id,name',
            'loans.copy.book:id,title,author',
            'loans' => fn ($q) => $q->latest('issued_at')->take(20),
        ]);

        return Inertia::render('school/modules/library-management/members/Show', [
            'member' => $member,
        ]);
    }

    public function update(UpdateLibraryMemberRequest $request, LibraryMember $member, UpdateLibraryMember $action): RedirectResponse
    {
        $this->authorize('update', $member);

        $action->handle($member, $request->validated());

        return redirect()->back()->with('success', 'Member updated successfully.');
    }

    public function destroy(LibraryMember $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        $member->delete();

        return redirect()->back()->with('success', 'Member removed successfully.');
    }
}
