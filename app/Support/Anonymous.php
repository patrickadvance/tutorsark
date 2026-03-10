<?php

namespace App\Support;

use Illuminate\Notifications\Notifiable;

class Anonymous
{
    use Notifiable;

    public $email;
    public $name;

    public function __construct(string $email, string $name = 'Form Submitter')
    {
        $this->email = $email;
        $this->name = $name;
    }

    /**
     * Route notifications for the mail channel.
     *
     * @return string
     */
    public function routeNotificationForMail()
    {
        return $this->email;
    }
}
