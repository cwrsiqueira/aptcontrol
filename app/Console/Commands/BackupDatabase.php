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
        $origin = (string) $this->argument('origin');
        $filename = $backups->create($origin);

        if ($filename === null) {
            $this->info('Já existe backup automático de hoje; nada a fazer.');

            return self::SUCCESS;
        }

        $this->info('Backup salvo: '.$filename);

        return self::SUCCESS;
    }
}
