<?php

namespace App\Console\Commands;

use App\Support\Tenancy\RowLevelSecurity;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tenancy:rls {--sync : Re-apply RLS policies and grants to every tenant table}')]
#[Description('Show (or sync) PostgreSQL Row-Level Security protection for tenant tables')]
class TenancyRowLevelSecurity extends Command
{
    public function handle(RowLevelSecurity $rowLevelSecurity): int
    {
        if (! $rowLevelSecurity->isSupported()) {
            $this->components->error('Row-Level Security requires the pgsql driver and tenancy.row_level_security.enabled = true.');

            return self::FAILURE;
        }

        if ($this->option('sync')) {
            $tables = $rowLevelSecurity->sync();
            $this->components->info(sprintf('Protected %d tenant tables.', count($tables)));
        }

        $status = $rowLevelSecurity->status();

        $this->table(
            ['Table', 'RLS enabled', 'Policy'],
            array_map(fn (array $row): array => [
                $row['table'],
                $row['rls_enabled'] ? 'yes' : 'NO',
                $row['policy'] ? 'yes' : 'NO',
            ], $status),
        );

        $unprotected = array_filter($status, fn (array $row): bool => ! $row['rls_enabled'] || ! $row['policy']);

        $this->components->twoColumnDetail('Runtime role', $rowLevelSecurity->role().($rowLevelSecurity->roleExists() ? '' : ' (missing)'));
        $this->components->twoColumnDetail('Protected tables', (string) (count($status) - count($unprotected)));
        $this->components->twoColumnDetail('Unprotected tables', (string) count($unprotected));

        return $unprotected === [] && $rowLevelSecurity->roleExists() ? self::SUCCESS : self::FAILURE;
    }
}
