<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {origin=automatico : automatico ou manual}';

    protected $description = 'Guarda uma cópia do banco e um CSV de cada tabela';

    public function handle(DatabaseBackup $backups): int
    {
        $filename = $backups->create((string) $this->argument('origin'));
        $this->info('Backup salvo: '.$filename);

        return self::SUCCESS;
    }
}
