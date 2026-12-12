<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class DatabaseBackup
{
    public const RETENTION_DAYS = 30;

    /**
     * @return string|null Nome do ZIP criado, ou null se o automático do dia já existir
     */
    public function create(string $origin): ?string
    {
        $origin = $this->origin($origin);
        $this->assertSqliteFile();

        if ($origin === 'automatico' && $this->hasAutomaticBackupForDate(now()->toDateString())) {
            return null;
        }

        $directory = $this->directory();
        $temp = $directory.'/tmp-'.bin2hex(random_bytes(4));
        $filename = 'backup-'.now()->format('Y-m-d_His').'-'.$origin.'.zip';
        $zipPath = $directory.'/'.$filename;

        if (!mkdir($temp) && !is_dir($temp)) {
            throw new RuntimeException('Não foi possível preparar a pasta do backup.');
        }

        try {
            $this->vacuumInto($temp.'/banco.sqlite');
            $this->writeCsvs($temp.'/csv');
            $this->zip($temp, $zipPath);
        } catch (\Throwable $e) {
            if (is_file($zipPath)) {
                unlink($zipPath);
            }
            throw $e;
        } finally {
            $this->deleteDirectory($temp);
        }

        $this->prune();

        return $filename;
    }

    public function list(): array
    {
        $directory = $this->directory();
        $items = [];

        foreach (scandir($directory) ?: [] as $name) {
            if (!$this->isBackupName($name)) {
                continue;
            }

            $path = $directory.'/'.$name;
            $items[] = [
                'name' => $name,
                'origin' => str_ends_with($name, '-manual.zip') ? 'Manual' : 'Automático',
                'when' => $this->labelFromName($name),
                'size' => $this->sizeLabel((int) filesize($path)),
                'timestamp' => filemtime($path) ?: 0,
            ];
        }

        usort($items, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return $items;
    }

    public function path(string $filename): string
    {
        $this->assertBackupName($filename);
        $path = $this->directory().'/'.$filename;

        if (!is_file($path)) {
            throw new RuntimeException('Backup não encontrado.');
        }

        return $path;
    }

    public function restore(string $filename): void
    {
        $this->assertSqliteFile();
        $zipPath = $this->path($filename);
        $temp = $this->directory().'/tmp-'.bin2hex(random_bytes(4));

        if (!mkdir($temp) && !is_dir($temp)) {
            throw new RuntimeException('Não foi possível preparar a restauração.');
        }

        try {
            $extracted = $this->extractDatabase($zipPath, $temp);
            $safety = $this->directory().'/pre-restauracao-'.now()->format('Y-m-d_His').'.sqlite';

            Artisan::call('down', ['--retry' => 60, '--refresh' => 15]);

            try {
                $this->vacuumInto($safety);
                $this->replaceDatabase($extracted);
            } finally {
                Artisan::call('up');
            }
        } finally {
            $this->deleteDirectory($temp);
        }
    }

    public function prune(): void
    {
        $limit = now()->subDays(self::RETENTION_DAYS)->getTimestamp();

        foreach (scandir($this->directory()) ?: [] as $name) {
            if (!$this->isBackupName($name) && !preg_match('/^pre-restauracao-\d{4}-\d{2}-\d{2}_\d{6}\.sqlite$/', $name)) {
                continue;
            }

            $path = $this->directory().'/'.$name;
            $modified = filemtime($path) ?: 0;

            if ($modified > 0 && $modified < $limit) {
                unlink($path);
            }
        }
    }

    public function hasAutomaticBackupForDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $prefix = 'backup-'.$date.'_';

        foreach (scandir($this->directory()) ?: [] as $name) {
            if (str_starts_with($name, $prefix) && str_ends_with($name, '-automatico.zip')) {
                return true;
            }
        }

        return false;
    }

    private function origin(string $origin): string
    {
        if (!in_array($origin, ['automatico', 'manual'], true)) {
            throw new InvalidArgumentException('A origem do backup deve ser automática ou manual.');
        }

        return $origin;
    }

    private function assertSqliteFile(): void
    {
        $connection = config('database.default');

        if (config("database.connections.{$connection}.driver") !== 'sqlite') {
            throw new RuntimeException('O backup automático está disponível para o banco SQLite.');
        }

        $path = $this->databasePath();

        if ($path === ':memory:' || $path === '') {
            throw new RuntimeException('O banco em memória não pode ser copiado.');
        }

        if (!is_file($path)) {
            throw new RuntimeException('Arquivo do banco não encontrado.');
        }
    }

    private function databasePath(): string
    {
        $connection = config('database.default');
        $path = (string) config("database.connections.{$connection}.database");

        if ($path === ':memory:') {
            return $path;
        }

        // Caminho absoluto no Linux começa com /; no Windows, com C:\ ou C:/.
        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        return base_path($path);
    }

    private function isAbsolutePath(string $path): bool
    {
        if (str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            return true;
        }

        return strlen($path) >= 3
            && ctype_alpha($path[0])
            && $path[1] === ':'
            && ($path[2] === '\\' || $path[2] === '/');
    }

    private function directory(): string
    {
        $directory = storage_path('app/backups');

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar a pasta de backups.');
        }

        return $directory;
    }

    private function vacuumInto(string $destination): void
    {
        if (is_file($destination)) {
            unlink($destination);
        }

        $pdo = DB::connection()->getPdo();
        $pdo->exec('VACUUM INTO '.$pdo->quote($destination));

        if (!is_file($destination)) {
            throw new RuntimeException('Não foi possível copiar o banco.');
        }
    }

    private function writeCsvs(string $directory): void
    {
        if (!mkdir($directory) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível preparar os arquivos CSV.');
        }

        $tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

        foreach ($tables as $table) {
            $name = $table->name;

            if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                continue;
            }

            $columns = array_map(function ($column) {
                return $column->name;
            }, DB::select('PRAGMA table_info('.$name.')'));

            $handle = fopen($directory.'/'.$name.'.csv', 'w');

            if ($handle === false) {
                throw new RuntimeException('Não foi possível gravar o CSV de '.$name.'.');
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns, ';');

            foreach (DB::table($name)->cursor() as $row) {
                $line = [];

                foreach ($columns as $column) {
                    $value = $row->{$column};
                    $line[] = $value === null ? '' : (is_scalar($value) ? $value : json_encode($value));
                }

                fputcsv($handle, $line, ';');
            }

            fclose($handle);
        }
    }

    private function zip(string $source, string $destination): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('A extensão ZIP do PHP não está disponível.');
        }

        $zip = new ZipArchive();

        if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o arquivo de backup.');
        }

        $zip->addFile($source.'/banco.sqlite', 'banco.sqlite');

        foreach (scandir($source.'/csv') ?: [] as $name) {
            if (str_ends_with($name, '.csv')) {
                $zip->addFile($source.'/csv/'.$name, 'csv/'.$name);
            }
        }

        $zip->close();
    }

    private function extractDatabase(string $zipPath, string $temp): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('A extensão ZIP do PHP não está disponível.');
        }

        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Não foi possível abrir o backup.');
        }

        $extracted = $zip->locateName('banco.sqlite') !== false && $zip->extractTo($temp, 'banco.sqlite');
        $zip->close();

        if (!$extracted || !is_file($temp.'/banco.sqlite')) {
            throw new RuntimeException('Este backup não contém a cópia do banco.');
        }

        return $temp.'/banco.sqlite';
    }

    private function replaceDatabase(string $extracted): void
    {
        $database = $this->databasePath();
        $incoming = $database.'.incoming';

        if (!copy($extracted, $incoming)) {
            throw new RuntimeException('Não foi possível preparar o banco restaurado.');
        }

        DB::disconnect();

        foreach (['-wal', '-shm'] as $suffix) {
            if (is_file($database.$suffix)) {
                unlink($database.$suffix);
            }
        }

        if (!rename($incoming, $database)) {
            if (is_file($incoming)) {
                unlink($incoming);
            }

            throw new RuntimeException('Não foi possível substituir o banco.');
        }

        DB::purge();
    }

    private function assertBackupName(string $filename): void
    {
        if (!$this->isBackupName($filename)) {
            throw new RuntimeException('Backup não encontrado.');
        }
    }

    private function isBackupName(string $filename): bool
    {
        return (bool) preg_match('/^backup-\d{4}-\d{2}-\d{2}_\d{6}-(automatico|manual)\.zip$/', $filename);
    }

    private function labelFromName(string $filename): string
    {
        preg_match('/^backup-(\d{4})-(\d{2})-(\d{2})_(\d{2})(\d{2})\d{2}-/', $filename, $matches);

        return $matches[3].'/'.$matches[2].'/'.$matches[1].' '.$matches[4].':'.$matches[5];
    }

    private function sizeLabel(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024)), 0, ',', '.').' KB';
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($directory);
    }
}
