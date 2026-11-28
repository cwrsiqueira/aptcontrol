<?php

namespace Tests\Feature;

use App\Services\DatabaseBackup;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class DatabaseBackupTest extends TestCase
{
    private string $database = '';

    private array $created = [];

    protected function tearDown(): void
    {
        DB::purge('sqlite');

        if (is_file($this->database ?? '')) {
            unlink($this->database);
        }

        foreach ($this->created as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        if (is_file(storage_path('framework/down'))) {
            unlink(storage_path('framework/down'));
        }

        parent::tearDown();
    }

    public function test_backup_zip_contains_database_and_csv_and_restore_returns_previous_data(): void
    {
        $this->database = storage_path('framework/testing-backup-'.uniqid().'.sqlite');
        $pdo = new \PDO('sqlite:'.$this->database);
        $pdo->exec('CREATE TABLE sample (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO sample (name) VALUES ('Antes')");
        unset($pdo);

        config(['database.connections.sqlite.database' => $this->database]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $backups = app(DatabaseBackup::class);
        $filename = $backups->create('manual');
        $this->created[] = storage_path('app/backups/'.$filename);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open(storage_path('app/backups/'.$filename)) === true);
        $this->assertNotFalse($zip->locateName('banco.sqlite'));
        $this->assertNotFalse($zip->locateName('csv/sample.csv'));
        $this->assertStringContainsString('Antes', $zip->getFromName('csv/sample.csv'));
        $zip->close();

        DB::table('sample')->insert(['name' => 'Depois']);
        $backups->restore($filename);

        DB::purge('sqlite');
        $this->assertSame(['Antes'], DB::table('sample')->pluck('name')->all());

        $safety = glob(storage_path('app/backups/pre-restauracao-*.sqlite')) ?: [];
        $this->created = array_merge($this->created, $safety);
        $this->assertNotEmpty($safety);
        $this->assertFileDoesNotExist(storage_path('framework/down'));
    }

    public function test_automatic_backup_skips_when_one_already_exists_for_today(): void
    {
        $this->database = storage_path('framework/testing-backup-'.uniqid().'.sqlite');
        $pdo = new \PDO('sqlite:'.$this->database);
        $pdo->exec('CREATE TABLE sample (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO sample (name) VALUES ('Ok')");
        unset($pdo);

        config(['database.connections.sqlite.database' => $this->database]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $backups = app(DatabaseBackup::class);
        $first = $backups->create('automatico');
        $this->assertNotNull($first);
        $this->created[] = storage_path('app/backups/'.$first);

        $second = $backups->create('automatico');
        $this->assertNull($second);

        $manual = $backups->create('manual');
        $this->assertNotNull($manual);
        $this->created[] = storage_path('app/backups/'.$manual);
    }
}
