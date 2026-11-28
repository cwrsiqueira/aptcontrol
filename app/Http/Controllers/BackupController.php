<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Services\DatabaseBackup;
use Illuminate\Support\Facades\Auth;

class BackupController extends Controller
{
    public function index(DatabaseBackup $backups)
    {
        if ($redirect = $this->adminOnly()) {
            return $redirect;
        }

        return view('backups.index', [
            'user_permissions' => Helper::get_permissions(),
            'backups' => $backups->list(),
        ]);
    }

    public function store(DatabaseBackup $backups)
    {
        if ($redirect = $this->adminOnly()) {
            return $redirect;
        }

        try {
            $backups->create('manual');
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => 'Não foi possível fazer o backup.']);
        }

        return redirect()->route('backups.index')->with('success', 'Backup guardado.');
    }

    public function download(string $backup, DatabaseBackup $backups)
    {
        if ($redirect = $this->adminOnly()) {
            return $redirect;
        }

        try {
            $path = $backups->path($backup);
        } catch (\Throwable $e) {
            return redirect()->route('backups.index')->withErrors(['backup' => 'Backup não encontrado.']);
        }

        return response()->download($path, $backup);
    }

    public function restore(string $backup, DatabaseBackup $backups)
    {
        if ($redirect = $this->adminOnly()) {
            return $redirect;
        }

        try {
            $backups->restore($backup);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('backups.index')->withErrors([
                'backup' => 'Não foi possível restaurar este backup. A cópia anterior do banco foi mantida.',
            ]);
        }

        return redirect()->route('backups.index')->with('success', 'Backup restaurado. O banco que estava em uso ficou guardado na pasta de backups.');
    }

    private function adminOnly()
    {
        if (!Auth::user()->is_admin) {
            return redirect()->route('home')->withErrors([
                'no-access' => 'Solicite acesso ao administrador!',
            ]);
        }

        return null;
    }
}
