<?php

namespace App\Console\Commands;

use App\Services\DeliveryEpochDateRepair;
use Illuminate\Console\Command;

class RepairEpochDeliveryDates extends Command
{
    protected $signature = 'deliveries:repair-epoch-dates
                            {--backup= : Caminho do SQLite de backup com as datas originais}
                            {--dry-run : Só mostra o que faria, sem gravar}
                            {--apply-weekend : Após restaurar, empurra sábado/domingo (padrão: sim)}
                            {--no-weekend : Não aplica a regra de sábado/domingo}';

    protected $description = 'Restaura datas de planos em 1970 a partir de um backup SQLite';

    public function handle(DeliveryEpochDateRepair $repair): int
    {
        $backup = (string) $this->option('backup');
        if ($backup === '') {
            $this->error('Informe --backup=/caminho/do/arquivo.sqlite');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $applyWeekend = !$this->option('no-weekend');
        if ($this->option('apply-weekend')) {
            $applyWeekend = true;
        }

        $result = $repair->repair($backup, $dryRun, $applyWeekend);

        $prefix = $dryRun ? '[simulação] ' : '';
        $this->info($prefix.'Restaurados: '.$result['restored']);
        $this->info($prefix.'Sem match no backup: '.$result['missing']);
        $this->info($prefix.'Backup com data inválida: '.$result['skipped_invalid_backup']);
        $this->info($prefix.'Ajustados sábado/domingo: '.$result['weekend_adjusted']);

        return self::SUCCESS;
    }
}
