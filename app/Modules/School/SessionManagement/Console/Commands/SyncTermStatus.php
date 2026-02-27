<?php

namespace App\Modules\School\SessionManagement\Console\Commands;

use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Console\Command;

class SyncTermStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'terms:sync-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize the status of terms based on their start and end dates';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting term status synchronization...');

        $totalSynced = 0;

        AcademicSession::with('terms')
            ->get()
            ->each(function (AcademicSession $session) use (&$totalSynced) {

                $this->line("Processing session: {$session->name}");

                foreach ($session->terms as $term) {
                    $term->syncStatus(quiet: true);

                    $totalSynced++;

                    $this->line(" - Updated term '{$term->name}' → {$term->status->value}");
                }

                // Reorder terms within this session
                Term::reorderWithinSession($session->id);

                // Sync the session's own status from its terms' date span
                $session->syncStatus();
                $this->line(" ✓ Session '{$session->name}' status → {$session->fresh()->status->value}");
            });

        $this->info("Synchronization completed. {$totalSynced} term(s) updated.");

        return self::SUCCESS;
    }
}
