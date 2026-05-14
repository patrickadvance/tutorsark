<?php

namespace App\Features;

class SupportManagement
{
    /**
     * Support is a platform-level service available to all schools — not gated by subscription.
     */
    public function resolve(): bool
    {
        return true;
    }
}
