<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Stancl\Tenancy\Features\UserImpersonation;

class ImpersonationController extends Controller
{
    /**
     * Handle the impersonation request.
     *
     * @param  string  $token
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function __invoke(string $token)
    {
        return UserImpersonation::makeResponse($token);
    }
}
