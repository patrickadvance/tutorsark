<?php

use App\Broadcasting\SchoolChannel;
use App\Broadcasting\SchoolUserChannel;
use App\Broadcasting\UserChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', UserChannel::class);

Broadcast::channel('App.Models.School.{schoolId}', SchoolChannel::class);

Broadcast::channel('School.{schoolId}.User.{userId}', SchoolUserChannel::class);