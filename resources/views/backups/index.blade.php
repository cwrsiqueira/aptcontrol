@extends('layouts.template')

@section('title', 'Backup')

@section('content')
    <main role="main" class="col-md-9 ml-sm-auto col-lg pt-3 px-4 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">Backup</h2>
            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Fazer backup agora</button>
            </form>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button>
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Origem</th>
                            <th>Tamanho</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $backup)
                            <tr>
                                <td>{{ $backup['when'] }}</td>
                                <td>{{ $backup['origin'] }}</td>
                                <td>{{ $backup['size'] }}</td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('backups.download', $backup['name']) }}">Baixar</a>
                                    <form class="d-inline" method="POST"
                                        action="{{ route('backups.restore', $backup['name']) }}"
                                        onsubmit="return confirm('Restaurar o backup de {{ $backup['when'] }}? O sistema volta para os dados dessa cópia. A cópia de agora fica guardada antes da troca.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Nenhum backup ainda. Use Fazer backup agora para guardar a primeira cópia.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-muted small mb-2">
            Cada backup traz a cópia do banco e um CSV de cada tabela. As cópias ficam guardadas por 30 dias.
            Arquivos de orçamento que estão fora do banco não entram na restauração.
        </p>
        <p class="text-muted small mb-0">
            A cópia do dia, às 02:00, só acontece com esta tarefa no painel da hospedagem. Troque o caminho pela pasta do projeto:
        </p>
        <pre class="small bg-light border rounded p-2 mb-0">* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1</pre>
    </main>
@endsection
