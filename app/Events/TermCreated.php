<?php

namespace App\Events;

use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TermCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Term $term,
        public int $schoolId,
    ) {}
}
