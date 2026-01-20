<?php

namespace Database\Factories\Auth\Passport;

use App\Models\Auth\Passport\Client;
use Laravel\Passport\Database\Factories\ClientFactory as PassportClientFactory;


/**
 * @extends PassportClientFactory<Client>
 */
class ClientFactory extends PassportClientFactory
{
    protected $model = Client::class;
}
