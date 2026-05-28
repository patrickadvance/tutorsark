<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\LibraryMember;

class UpdateLibraryMember
{
    public function handle(LibraryMember $member, array $data): LibraryMember
    {
        $member->update($data);

        return $member->fresh();
    }
}
