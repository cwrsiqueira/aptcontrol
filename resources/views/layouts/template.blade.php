<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') - {{ config('app.name', 'Laravel') }}</title>

    <link rel="canonical" href="https://getbootstrap.com/docs/4.0/examples/dashboard/">

    <!-- Bootstrap core CSS -->
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">

    <!-- Custom styles for this template -->
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">

    {{-- FONT AWESOME --}}
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.0/css/all.css"
        integrity="sha384-lZN37f5QGtY3VHgisS14W3ExzMWZxybE1SJSEsQp9S+oqd12jhcu+A56Ebc1zFSJ" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <!-- MY Custom styles -->
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">

    @yield('css')
</head>

<body>
    {{-- Navbar --}}
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0">
        <div>
            <a class="navbar-brand col-sm-3 col-md-2 mr-0" href="{{ route('home') }}">
                <img src="{{ asset('favicon.ico') }}" width="25" alt="Logotipo PSDControl">
                {{ config('app.name', 'Laravel') }}
            </a>
        </div>
        <span style="color:#fff;">Olá, {{ Auth::user()->name ?? '' }}</span>
        <ul class="navbar-nav px-3">
            <li class="nav-item text-nowrap">
                <a class="nav-link" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('Logout') }}</a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
            </li>
        </ul>
    </nav>

    <div class="container-fluid">
        <div class="row">
            {{-- Menu lateral --}}
            <nav class="col-md-2 d-none d-md-block bg-light sidebar">
                <div class="sidebar-sticky">
                    <ul class="nav flex-column">

                        <li class="nav-item">
                            <a class="nav-link @if (Request::is('home')) active @endif"
                                href="{{ route('home') }}">
                                <span data-feather="home"></span>
                                Painel <span class="sr-only">(current)</span>
                            </a>
                        </li>
                        <li class="nav-item" @if (in_array('menu-produtos', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['products', 'products/*'])) active @endif"
                                href="{{ route('products.index') }}">
                                <span data-feather="shopping-cart"></span>
                                Produtos
                            </a>
                        </li>

                        <li class="nav-item" @if (in_array('menu-clientes', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['clients', 'categories', 'clients/*', 'categories/*'])) active @endif"
                                href="{{ route('clients.index') }}">
                                <span data-feather="users"></span>
                                Clientes
                            </a>
                        </li>

                        <li class="nav-item" @if (in_array('menu-vendedores', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['sellers', 'sellers/*'])) active @endif"
                                href="{{ route('sellers.index') }}">
                                <span data-feather="dollar-sign"></span>
                                Vendedores
                            </a>
                        </li>

                        <li class="nav-item" @if (in_array('menu-pedidos', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['orders', 'orders/*', 'order_products', 'order_products/*'])) active @endif"
                                href="{{ route('orders.index') }}">
                                <span data-feather="file"></span>
                                Pedidos
                            </a>
                        </li>

                        {{-- Exibe o módulo somente para usuários autorizados. --}}
                        <li class="nav-item" @if (in_array('menu-compras', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['purchases', 'purchases/*'])) active @endif"
                                href="{{ route('purchases.index') }}">
                                <span data-feather="shopping-bag"></span>
                                Compras
                            </a>
                        </li>

                        <li class="nav-item" @if (in_array('menu-relatorios', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['reports', 'reports/*'])) active @endif"
                                href="{{ route('reports.index') }}">
                                <span data-feather="bar-chart-2"></span>
                                Relatórios
                            </a>
                        </li>

                        <li class="nav-item" @if (in_array('menu-logistica', $user_permissions) || Auth::user()->is_admin) @else style="display:none;" @endif>
                            <a class="nav-link @if (Request::is(['logistica', 'trucks', 'trucks/*', 'zones', 'zones/*'])) active @endif"
                                href="{{ route('logistica.index') }}">
                                <span data-feather="truck"></span>
                                Logística
                            </a>
                        </li>
                        <hr>

                        <li class="nav-item">
                            <h6 class="nav-link">Configurações</h6>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link @if (Request::is('users')) active @endif"
                                href="{{ route('users.index') }}">
                                <span data-feather="user"></span>
                                Perfil do usuário
                            </a>
                        </li>

                        @if (Auth::user()->is_admin)
                            <li class="nav-item">
                                <a class="nav-link @if (Request::is('permissions')) active @endif"
                                    href="{{ route('permissions.index') }}">
                                    <span data-feather="lock"></span>
                                    Usuários & Permissões
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link @if (Request::is('logs')) active @endif"
                                    href="{{ route('logs.index') }}">
                                    <span data-feather="list"></span>
                                    Log do Sistema
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link @if (Request::is(['backups', 'backups/*'])) active @endif"
                                    href="{{ route('backups.index') }}">
                                    <span data-feather="download"></span>
                                    Backup
                                </a>
                            </li>
                        @endif
                        <hr>

                        @if (Auth::user()->confirmed_user == 9)
                            <li class="nav-item">
                                <h6 class="nav-link">Acesso Desenvolvedor</h6>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link @if (Request::is(['permission-items', 'permission-items/*'])) active @endif"
                                    href="{{ route('permission-items.index') }}">
                                    <span data-feather="list"></span>
                                    Cadastro de Permissões
                                </a>
                            </li>
                        @endif

                    </ul>

                </div>
            </nav>

            {{-- Content --}}
            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 pt-3 px-4">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script>
        window.jQuery || document.write('<script src="{{ asset('js/jquery.min.js') }}"><\/script>')
    </script>
    <script src="{{ asset('js/popper.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap.min.js') }}"></script>

    <!-- Icons -->
    <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
    <script>
        feather.replace()
    </script>

    <script src="{{ asset('js/jquery.mask.min.js') }}"></script>

    <script>
        let BASE_URL = "{{ asset('/') }}"
    </script>

    @yield('js')

</body>

</html>
