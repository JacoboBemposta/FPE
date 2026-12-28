@php
    $navidad = config('tema.navidad_hasta') && now('Europe/Madrid')->toDateString() < config('tema.navidad_hasta');
@endphp
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="RedFPE — Certificados de profesionalidad y Formación Profesional para el Empleo. Conexión directa entre academias, docentes y alumnado.">
    <meta name="update-role-route" content="{{ route('user.updateRole') }}">
    <meta name="user-rol" content="{{ Auth::user()?->rol ?? '' }}">
    @auth
    <meta name="user-name" content="{{ Auth::user()->name }}">
    <meta name="user-email" content="{{ Auth::user()->email }}">
    @endauth
    <title>@yield('title', config('app.name', 'RedFPE') . ' — Formación Profesional para el Empleo')</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo.webp') }}">

    <!-- Preconnect hints -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <!-- Tipografías autoalojadas (variables, subset latino) con precarga de las críticas -->
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: 'Inter'; font-style: normal; font-weight: 400 600; font-display: swap; src: url("{{ asset('fonts/inter-latin-var.woff2') }}") format('woff2'); }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 500 700; font-display: swap; src: url("{{ asset('fonts/plus-jakarta-sans-latin-var.woff2') }}") format('woff2'); }
        @font-face { font-family: 'JetBrains Mono'; font-style: normal; font-weight: 400 600; font-display: swap; src: url("{{ asset('fonts/jetbrains-mono-latin-var.woff2') }}") format('woff2'); }
        /* Fallbacks con métricas ajustadas: el cambio a la fuente web no desplaza el contenido (CLS) */
        @font-face { font-family: 'Inter Fallback'; src: local('Arial'), local('ArialMT'), local('Helvetica'); size-adjust: 106.62%; ascent-override: 90.86%; descent-override: 22.62%; line-gap-override: 0%; }
        @font-face { font-family: 'Plus Jakarta Sans Fallback'; src: local('Arial Bold'), local('Arial-BoldMT'), local('Arial'), local('Helvetica'); size-adjust: 101.20%; ascent-override: 102.57%; descent-override: 21.94%; line-gap-override: 0%; }
        @font-face { font-family: 'JetBrains Mono Fallback'; src: local('Courier New'), local('CourierNewPSMT'), local('Courier'); size-adjust: 99.98%; ascent-override: 102.02%; descent-override: 30%; line-gap-override: 0%; }
    </style>

    <!-- CSS Crítico mínimo de retícula (evita CLS mientras activa Bootstrap asíncrono) -->
    <style>
        *, ::after, ::before { box-sizing: border-box; }
        body { margin: 0; background-color: #F7F7F5; color: #111827; }
        .container, .container-fluid { width: 100%; padding-right: 0.75rem; padding-left: 0.75rem; margin-right: auto; margin-left: auto; }
        .row { --bs-gutter-x: 1.5rem; --bs-gutter-y: 0; display: flex; flex-wrap: wrap; margin-top: calc(-1 * var(--bs-gutter-y)); margin-right: calc(-.5 * var(--bs-gutter-x)); margin-left: calc(-.5 * var(--bs-gutter-x)); }
        .row > * { flex-shrink: 0; width: 100%; max-width: 100%; padding-right: calc(var(--bs-gutter-x) * .5); padding-left: calc(var(--bs-gutter-x) * .5); margin-top: var(--bs-gutter-y); }
        @media (min-width: 576px) { .container { max-width: 540px; } }
        @media (min-width: 768px) { .container { max-width: 720px; } .col-md-4 { flex: 0 0 auto; width: 33.33333333%; } .col-md-6 { flex: 0 0 auto; width: 50%; } }
        @media (min-width: 992px) {
            .container { max-width: 960px; }
            .col-lg-4 { flex: 0 0 auto; width: 33.33333333%; }
            .col-lg-5 { flex: 0 0 auto; width: 41.66666667%; }
            .col-lg-6 { flex: 0 0 auto; width: 50%; }
            .col-lg-7 { flex: 0 0 auto; width: 58.33333333%; }
            .col-lg-8 { flex: 0 0 auto; width: 66.66666667%; }
            .navbar-expand-lg { flex-wrap: nowrap; justify-content: flex-start; }
            .navbar-expand-lg .navbar-nav { flex-direction: row; }
            .navbar-expand-lg .navbar-collapse { display: flex !important; flex-basis: auto; }
            .navbar-expand-lg .navbar-toggler { display: none; }
        }
        @media (min-width: 1200px) { .container { max-width: 1160px; } }
        @media (min-width: 1400px) { .container { max-width: 1240px; } }
        .navbar > .container { display: flex; flex-wrap: inherit; align-items: center; justify-content: space-between; }
        .navbar-collapse { flex-basis: 100%; flex-grow: 1; align-items: center; }
        .collapse:not(.show) { display: none; }
        .d-flex { display: flex !important; }
        .align-items-center { align-items: center !important; }
        .ms-auto { margin-left: auto !important; }
        .list-unstyled { padding-left: 0; list-style: none; }
    </style>

    <!-- Bootstrap 5 CSS -->
    <!-- Autoalojado (v5.3.2, verificado contra su hash SRI oficial): carga bloqueante del mismo origen = 0 CLS -->
    <link href="{{ asset('css/bootstrap.min.css?v=5.3.2') }}" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw=="
          crossorigin="anonymous" referrerpolicy="no-referrer"
          media="print" data-async-css>

    @if(Auth::check() || request()->routeIs('ayuda'))
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css"
          crossorigin="anonymous"
          media="print" data-async-css>
    @endif


    <noscript>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    </noscript>

    <!-- Sistema de Diseño RedFPE -->
    <link rel="stylesheet" href="{{ asset('css/redfpe.css?v=1.5') }}">
    @if($navidad)
    <!-- Tema navideño temporal (config/tema.php) -->
    <link rel="stylesheet" href="{{ asset('css/navidad.css?v=5') }}">
    @endif

    <!-- Activador temprano de CSS asíncrono y configuración global -->
    <script src="{{ asset('public/js/config.js?v=4') }}" defer></script>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL"
            crossorigin="anonymous"
            defer></script>

    @if(Auth::check() || request()->routeIs('ayuda'))
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"
            crossorigin="anonymous"
            defer></script>
    @endif

    @yield('styles')
    @stack('styles')
</head>
<body>
    <div id="app">
        <!-- Cabecera Principal Institucional -->
        <header>
            <nav class="navbar navbar-expand-lg rf-navbar" aria-label="Navegación principal">
                @if($navidad)
                <div class="rf-navidad-luces" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                @endif
                <div class="container">
                    <a class="rf-brand" href="{{ url('/') }}">
                        <img src="{{ asset('logo.webp') }}" alt="" width="36" height="36" fetchpriority="high" class="rf-brand-logo">
                        <span class="rf-brand-text">
                            <span class="rf-brand-name">RedFPE</span>
                            <span class="rf-brand-tag d-none d-sm-inline">Formación para el Empleo</span>
                        </span>
                    </a>

                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Abrir menú de navegación">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarNav">
                        <!-- Navegación informativa pública -->
                        <ul class="navbar-nav rf-nav-links ms-lg-4 me-auto">
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">Inicio</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->routeIs('academias') ? 'active' : '' }}" href="{{ route('academias') }}">Academias</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->routeIs('docentes') ? 'active' : '' }}" href="{{ route('docentes') }}">Docentes</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->routeIs('alumnos') ? 'active' : '' }}" href="{{ route('alumnos') }}">Alumnos</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">Sobre RedFPE</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rf-nav-link {{ request()->routeIs('ayuda') ? 'active' : '' }}" href="{{ route('ayuda') }}">Ayuda</a>
                            </li>
                        </ul>

                        <!-- Acciones de sesión y acceso a panel -->
                        <ul class="navbar-nav align-items-lg-center gap-2">
                            @guest
                                <li class="nav-item">
                                    <a class="btn rf-btn-ghost btn-sm w-100" href="{{ route('login') }}">
                                        Iniciar sesión
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="btn btn-primary btn-sm w-100" href="{{ route('register') }}">
                                        Crear cuenta
                                    </a>
                                </li>
                            @else
                                @if(Auth::user()->rol === 'admin')
                                    <li class="nav-item">
                                        <a class="nav-link rf-nav-link {{ request()->routeIs('admin.stats*') ? 'active' : '' }}" href="{{ route('admin.stats') }}">
                                            <i class="fas fa-chart-line me-1"></i>Estadísticas
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="btn btn-primary btn-sm w-100" href="{{ route('admin.panel') }}">
                                            <i class="fas fa-sliders-h"></i>Panel Admin
                                        </a>
                                    </li>
                                @elseif(Auth::user()->rol === 'academia')
                                    <li class="nav-item">
                                        <a class="btn btn-primary btn-sm w-100" href="{{ route('academia.miscursos') }}">
                                            <i class="fas fa-landmark"></i>Panel Academia
                                        </a>
                                    </li>
                                @elseif(Auth::user()->rol === 'profesor')
                                    <li class="nav-item">
                                        <a class="btn btn-primary btn-sm w-100" href="{{ route('profesor.miscursos') }}">
                                            <i class="fas fa-chalkboard-teacher"></i>Panel Docente
                                        </a>
                                    </li>
                                @elseif(Auth::user()->rol === 'alumno')
                                    <li class="nav-item">
                                        <a class="btn btn-primary btn-sm w-100" href="{{ route('alumno.index') }}">
                                            <i class="fas fa-compass"></i>Explorar Cursos
                                        </a>
                                    </li>
                                @endif

                                <!-- Menú desplegable de cuenta -->
                                <li class="nav-item dropdown ms-lg-1">
                                    @php
                                        $userName = Auth::user()?->name ?? 'Usuario';
                                        $userInitial = mb_strtoupper(mb_substr($userName, 0, 1));
                                        $rolLabels = [
                                            'academia' => 'Academia',
                                            'profesor' => 'Docente',
                                            'alumno'   => 'Alumno',
                                            'admin'    => 'Admin',
                                        ];
                                        $rolLabel = $rolLabels[Auth::user()?->rol ?? ''] ?? null;
                                    @endphp
                                    <a class="dropdown-toggle rf-user-trigger" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <span class="rf-user-avatar" aria-hidden="true">{{ $userInitial }}</span>
                                        <span class="text-truncate" style="max-width: 140px;">{{ $userName }}</span>
                                        @if($rolLabel)
                                            <span class="rf-role-pill d-none d-xl-inline-block">{{ $rolLabel }}</span>
                                        @endif
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                                        <li class="px-3 py-2 border-bottom mb-1">
                                            <div class="fw-semibold text-dark small text-truncate">{{ $userName }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">{{ Auth::user()?->email }}</div>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                                <i class="fas fa-user-pen text-muted" style="width: 16px;"></i>Editar perfil
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                                <i class="fas fa-user-xmark" style="width: 16px;"></i>Eliminar cuenta
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="dropdown-item text-danger w-100 border-0 bg-transparent text-start">
                                                    <i class="fas fa-arrow-right-from-bracket" style="width: 16px;"></i>Cerrar sesión
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </li>
                            @endguest
                        </ul>
                    </div>
                </div>
            </nav>
        </header>

        <!-- Mensajes de estado (solo se renderiza el contenedor si existe alerta activa) -->
        @if(session('success') || session('error'))
            <div class="container rf-flash-wrap">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
                        <i class="fas fa-check-circle me-3"></i>
                        <div class="flex-grow-1">{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
                        <i class="fas fa-circle-exclamation me-3"></i>
                        <div class="flex-grow-1">{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif
            </div>
        @endif

        <!-- Contenido Principal -->
        <main>
            @yield('content')
        </main>

        <!-- Pie de Página Institucional -->
        <footer class="rf-footer">
            <div class="container">
                <div class="row g-4">
                    <!-- Columna 1: Identidad y compromiso de privacidad -->
                    <div class="col-lg-4 col-md-6">
                        <a href="{{ url('/') }}" class="rf-footer-brand">
                            <img src="{{ asset('logo.webp') }}" alt="" width="34" height="34" loading="lazy">
                            <span>RedFPE</span>
                        </a>
                        <p class="rf-footer-desc">
                            Red de Formación Profesional para el Empleo. Conectamos centros acreditados, profesionales docentes y alumnado en torno a los Certificados de Profesionalidad.
                        </p>
                        <div class="rf-privacy-note">
                            <i class="fas fa-shield-halved" aria-hidden="true"></i>
                            <div>
                                <div class="text-white fw-semibold" style="font-size: 0.8rem;">Sin cookies de rastreo</div>
                                <div style="font-size: 0.76rem; color: #94A3B8; line-height: 1.45;">
                                    Cumplimiento estricto RGPD. Únicamente empleamos cookies técnicas de sesión.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Columna 2: Perfiles de la plataforma -->
                    <div class="col-lg-2 col-md-6 col-6">
                        <h2 class="rf-footer-heading">Perfiles</h2>
                        <ul class="rf-footer-list">
                            <li><a href="{{ route('academias') }}">Para Academias</a></li>
                            <li><a href="{{ route('docentes') }}">Para Docentes</a></li>
                            <li><a href="{{ route('alumnos') }}">Para Alumnos</a></li>
                            <li><a href="{{ route('ayuda') }}">Centro de Ayuda</a></li>
                        </ul>
                    </div>

                    <!-- Columna 3: Institucional y marco legal -->
                    <div class="col-lg-3 col-md-6 col-6">
                        <h2 class="rf-footer-heading">Institucional</h2>
                        <ul class="rf-footer-list">
                            <li><a href="{{ url('/') }}">Página de inicio</a></li>
                            <li><a href="{{ route('about') }}">Sobre RedFPE</a></li>
                            <li><a href="{{ route('privacy') }}">Política de Privacidad</a></li>
                            <li><a href="{{ route('terms') }}">Términos y Condiciones</a></li>
                        </ul>
                    </div>

                    <!-- Columna 4: Contacto directo y canales -->
                    <div class="col-lg-3 col-md-6">
                        <h2 class="rf-footer-heading">Contacto y Comunidad</h2>
                        <ul class="rf-footer-list">
                            <li class="rf-footer-contact-item">
                                <i class="fas fa-envelope" aria-hidden="true"></i>
                                <a href="mailto:info@redfpe.es">info@redfpe.es</a>
                            </li>
                            <li class="rf-footer-contact-item">
                                <i class="fas fa-phone" aria-hidden="true"></i>
                                <a href="tel:+34635156263">+34 635 15 62 63</a>
                            </li>
                        </ul>
                        <div class="rf-footer-social" aria-label="Canales de comunidad">
                            <a href="#" aria-label="LinkedIn de RedFPE">
                                <i class="fab fa-linkedin-in" aria-hidden="true"></i>
                            </a>
                            <a href="#" aria-label="Canal de Telegram de RedFPE">
                                <i class="fab fa-telegram-plane" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="rf-footer-bottom">
                    <div>
                        &copy; {{ date('Y') }} RedFPE. Todos los derechos reservados.
                    </div>
                    <div class="rf-footer-bottom-links">
                        <a href="{{ route('privacy') }}">Privacidad</a>
                        <a href="{{ route('terms') }}">Condiciones de uso</a>
                        <a href="{{ route('ayuda') }}">Soporte</a>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- ========================================================== -->
    <!-- MODAL 1: SELECCIÓN INICIAL DE ROL (PRIMER ACCESO / OAUTH)  -->
    <!-- ========================================================== -->
    @auth
    @if(is_null(Auth::user()->rol) && !Session::has('role_selected'))
    <div class="modal fade" id="roleSelectionModal" tabindex="-1" aria-labelledby="roleSelectionModalLabel"
         aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="rf-eyebrow mb-1"><span class="rf-eyebrow-dot"></span>Configuración inicial</span>
                        <h5 class="modal-title" id="roleSelectionModalLabel">Selecciona tu perfil en RedFPE</h5>
                    </div>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-4">
                        Indica cómo vas a utilizar la plataforma para habilitar las herramientas específicas de tu espacio de trabajo:
                    </p>

                    <form id="roleSelectionForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="form-check card role-option h-100 m-0 p-0">
                                    <input class="form-check-input" type="radio" name="rol" id="rolAcademia" value="academia" required>
                                    <label class="form-check-label card-body d-block" for="rolAcademia">
                                        <span class="role-option-icon"><i class="fas fa-landmark"></i></span>
                                        <h6 class="fw-bold mb-1 text-dark">Academia</h6>
                                        <small class="text-muted d-block">Programo certificados, gestiono alumnado, calificaciones y busco docentes.</small>
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check card role-option h-100 m-0 p-0">
                                    <input class="form-check-input" type="radio" name="rol" id="rolProfesor" value="profesor" required>
                                    <label class="form-check-label card-body d-block" for="rolProfesor">
                                        <span class="role-option-icon"><i class="fas fa-chalkboard-teacher"></i></span>
                                        <h6 class="fw-bold mb-1 text-dark">Docente</h6>
                                        <small class="text-muted d-block">Configuro mis especialidades formativas y presento candidaturas a centros.</small>
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check card role-option h-100 m-0 p-0">
                                    <input class="form-check-input" type="radio" name="rol" id="rolAlumno" value="alumno" required>
                                    <label class="form-check-label card-body d-block" for="rolAlumno">
                                        <span class="role-option-icon"><i class="fas fa-user-graduate"></i></span>
                                        <h6 class="fw-bold mb-1 text-dark">Alumno</h6>
                                        <small class="text-muted d-block">Busco cursos oficiales en mi localidad y contacto con academias sin coste.</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-end">
                    <button type="button" class="btn btn-primary px-4" id="confirmRoleBtn">
                        Confirmar perfil y continuar <i class="fas fa-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
    @endauth

    <!-- ========================================================== -->
    <!-- MODAL 2: EDICIÓN DE PERFIL                                 -->
    <!-- ========================================================== -->
    @auth
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileModalLabel">Editar datos de perfil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="editProfileForm" action="{{ route('user.updateProfile') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editName" class="form-label">Nombre o denominación</label>
                            <input type="text" class="form-control" id="editName" name="name"
                                   value="{{ Auth::user()->name }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">Tipo de cuenta</label>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="rf-role-radio-wrap">
                                        <input class="form-check-input" type="radio" name="rol" id="editRolAcademia"
                                               value="academia" {{ Auth::user()->rol === 'academia' ? 'checked' : '' }}>
                                        <label class="form-check-label w-100 text-center" for="editRolAcademia">
                                            <i class="fas fa-landmark d-block mb-1"></i>
                                            <small>Academia</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="rf-role-radio-wrap">
                                        <input class="form-check-input" type="radio" name="rol" id="editRolProfesor"
                                               value="profesor" {{ Auth::user()->rol === 'profesor' ? 'checked' : '' }}>
                                        <label class="form-check-label w-100 text-center" for="editRolProfesor">
                                            <i class="fas fa-chalkboard-teacher d-block mb-1"></i>
                                            <small>Docente</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="rf-role-radio-wrap">
                                        <input class="form-check-input" type="radio" name="rol" id="editRolAlumno"
                                               value="alumno" {{ Auth::user()->rol === 'alumno' ? 'checked' : '' }}>
                                        <label class="form-check-label w-100 text-center" for="editRolAlumno">
                                            <i class="fas fa-user-graduate d-block mb-1"></i>
                                            <small>Alumno</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-1">
                            <label for="editEmail" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="editEmail"
                                   value="{{ Auth::user()->email }}" readonly>
                            <small class="text-muted" style="font-size: 0.78rem;">El correo asociado a la cuenta no es modificable.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- MODAL 3: ELIMINACIÓN PERMANENTE DE CUENTA (RGPD)           -->
    <!-- ========================================================== -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="rf-status-badge rf-status-danger"><i class="fas fa-triangle-exclamation"></i>RGPD</span>
                        <h5 class="modal-title" id="deleteAccountModalLabel">Eliminación permanente de cuenta</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <form id="deleteAccountForm" action="{{ route('user.destroy') }}" method="POST">
                    @csrf
                    @method('DELETE')

                    <div class="modal-body">
                        <div class="alert alert-danger mb-4">
                            <div class="fw-semibold mb-1">Acción definitiva e irreversible</div>
                            <div class="small mb-0">
                                Se suprimirán permanentemente tu perfil, tus cursos vinculados y todos los registros asociados a tu cuenta en RedFPE.
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: var(--rf-bg-canvas);">
                                    <div class="fw-semibold small text-dark mb-2">Datos que se suprimirán</div>
                                    <ul class="small text-muted mb-0 ps-3">
                                        <li>Información personal y credenciales de acceso</li>
                                        <li>Historial de cursos y asignaciones</li>
                                        <li>Registros de actividad vinculados</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded border h-100" style="background-color: var(--rf-bg-canvas);">
                                    <div class="fw-semibold small text-dark mb-2">Implicaciones</div>
                                    <ul class="small text-muted mb-0 ps-3">
                                        <li>Pérdida inmediata de acceso al panel</li>
                                        <li>Imposibilidad de recuperación posterior</li>
                                        <li>Cancelación de servicios asociados</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-semibold mb-0 small text-uppercase text-muted">Verificación de seguridad</h6>
                                <span class="rf-status-badge rf-status-neutral">
                                    Verificaciones: <span id="confirmationsCount">0</span>/3
                                </span>
                            </div>

                            <div class="mb-3">
                                <label for="confirmationPhrase" class="form-label">
                                    1. Escribe exactamente <code class="rf-code">ELIMINAR MI CUENTA</code>:
                                </label>
                                <input type="text"
                                       class="form-control"
                                       id="confirmationPhrase"
                                       name="confirmation_phrase"
                                       placeholder="ELIMINAR MI CUENTA"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label for="currentPassword" class="form-label">2. Contraseña actual:</label>
                                <input type="password"
                                       class="form-control"
                                       id="currentPassword"
                                       name="current_password"
                                       placeholder="Introduce tu contraseña actual"
                                       required>
                            </div>

                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="finalConfirmation"
                                       name="final_confirmation"
                                       required>
                                <label class="form-check-label small fw-medium text-danger" for="finalConfirmation">
                                    3. Comprendo que esta operación es irreversible y solicito la supresión definitiva de mis datos.
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="btn btn-secondary"
                                id="confirmDeleteButton"
                                disabled>
                            <i class="fas fa-trash-can"></i>Eliminar cuenta definitivamente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="{{ asset('public/js/perfil.js?v=4') }}" defer></script>
    @endauth

    @if(config('chatbot.activo'))
        @include('partials.chatbot')
    @endif

    @if(($medicion = config('services.cloudflare_analytics.token')) && request()->routeIs(config('services.cloudflare_analytics.paginas')))
        <script type="module" src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon='@json(['token' => $medicion])'></script>
    @endif

    @yield('scripts')
    @stack('scripts')
</body>
</html>
