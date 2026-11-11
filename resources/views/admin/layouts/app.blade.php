<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - Gezegen</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.min.css') }}">
</head>
<body class="bg-light">

    {{-- Top bar: dark --}}
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <div class="d-flex align-items-center">
                {{-- Only on small screens: opens the sidebar --}}
                <button type="button" class="btn btn-outline-light btn-sm d-lg-none me-2"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
                <a class="navbar-brand" href="{{ route('admin.dashboard') }}">Gezegen</a>
            </div>
            <a href="{{ route('admin.profile') }}" class="navbar-text text-decoration-none">
                <i class="bi bi-person-circle me-1"></i>{{ auth('admin')->user()->name }}
            </a>
        </div>
    </nav>

    <div class="d-flex">

        {{-- Sidebar: light. Always visible on large screens, slides in on small screens. --}}
        <aside id="sidebar" class="offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0"
               style="width: 240px; min-height: calc(100vh - 56px);">
            <div class="offcanvas-header d-lg-none">
                <h5 class="offcanvas-title">Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-3">
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}"
                           class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}"
                           class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-people me-2"></i>Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cities.index') }}"
                           class="nav-link {{ request()->routeIs('admin.cities.*') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-geo-alt me-2"></i>Cities
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.hotels.index') }}"
                           class="nav-link {{ request()->routeIs('admin.hotels.*') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-building me-2"></i>Hotels
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.reviews.index') }}"
                           class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-chat-square-text me-2"></i>Reviews
                        </a>
                    </li>
                </ul>

                <form method="POST" action="{{ route('admin.logout') }}" class="mt-auto pt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark w-100">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </button>
                </form>
            </div>
        </aside>

        {{-- Page content --}}
        <main class="flex-grow-1 p-3 p-lg-4" style="min-width: 0;">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
