<?php

namespace App\Modules\School\LibraryManagement\Actions;

use App\Modules\School\LibraryManagement\Models\LibraryMember;
use Illuminate\Support\Str;
use Stancl\Tenancy\Facades\Tenancy;

class CreateLibraryMember
{
    public function handle(array $data): LibraryMember
    {
        $data['membership_number'] = $this->generateMembershipNumber();

        return LibraryMember::create($data);
    }

    private function generateMembershipNumber(): string
    {
        $prefix = strtoupper(Str::limit(tenant('id') ?? 'LIB', 4, ''));

        do {
            $number = $prefix . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (LibraryMember::where('membership_number', $number)->exists());

        return $number;
    }
}
