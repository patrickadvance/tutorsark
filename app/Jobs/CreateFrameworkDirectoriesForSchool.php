<?php

namespace App\Jobs;

use App\Models\School;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class CreateFrameworkDirectoriesForSchool implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected School $school) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->school->run(function ($school) {

            $directories = [
                storage_path('logs'),
                storage_path('app/public'),
                storage_path('app/private'),
                storage_path('framework/cache'),
                storage_path('framework/sessions'),
                storage_path('framework/views'),
                storage_path('framework/logs'),
                storage_path('framework/testing'),
            ];

            foreach ($directories as $directory) {
                if (!File::exists($directory)) {
                    File::makeDirectory($directory, 0777, true);
                }
            }
        });
    }
}
