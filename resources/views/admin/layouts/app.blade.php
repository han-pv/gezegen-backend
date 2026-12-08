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
    @php
        $me = auth('admin')->user();

        // Sidebar: [label, route name, active-on pattern(s, comma separated), icon, permission section]
        // A link is shown only when the route exists AND the role may "view" that section.
        $menu = [
            ['Bookings', 'admin.bookings.index', 'admin.bookings.*', 'bi-ticket-perforated', 'bookings'],
            ['Hotel bookings', 'admin.hotel-bookings.index', 'admin.hotel-bookings.*', 'bi-calendar-check', 'hotel_bookings'],
            ['Flights', 'admin.flights.index', 'admin.flights.*', 'bi-airplane', 'flights'],
            ['Airports', 'admin.airports.index', 'admin.airports.*', 'bi-geo', 'airports'],
            ['Users', 'admin.users.index', 'admin.users.*', 'bi-people', 'users'],
            ['Cities', 'admin.cities.index', 'admin.cities.*', 'bi-geo-alt', 'cities'],
            ['Hotels', 'admin.hotels.index', 'admin.hotels.*,admin.rooms.*', 'bi-building', 'hotels'],
            ['Reviews', 'admin.reviews.index', 'admin.reviews.*', 'bi-chat-square-text', 'reviews'],
            ['Staff', 'admin.staff.index', 'admin.staff.*', 'bi-person-badge', 'staff'],
            ['Roles', 'admin.roles.index', 'admin.roles.*', 'bi-shield-lock', 'roles'],
        ];
    @endphp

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
                <i class="bi bi-person-circle me-1"></i>{{ $me->name }}
                @if($me->role)<span class="badge text-bg-secondary ms-1">{{ $me->role->name }}</span>@endif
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

                    @foreach($menu as [$label, $routeName, $pattern, $icon, $section])
                        @if(Route::has($routeName) && $me->hasPermission($section, 'view'))
                            <li class="nav-item">
                                <a href="{{ route($routeName) }}"
                                   class="nav-link {{ request()->routeIs(...explode(',', $pattern)) ? 'active' : 'text-dark' }}">
                                    <i class="bi {{ $icon }} me-2"></i>{{ $label }}
                                </a>
                            </li>
                        @endif
                    @endforeach

                    {{-- Trash: for a Super Admin, and for anyone who may delete bookings, hotel bookings, flights or airports --}}
                    @if(Route::has('admin.trash.index') && ($me->isSuper() || $me->hasPermission('bookings', 'delete') || $me->hasPermission('hotel_bookings', 'delete') || $me->hasPermission('flights', 'delete') || $me->hasPermission('airports', 'delete')))
                        <li class="nav-item">
                            <a href="{{ route('admin.trash.index') }}"
                               class="nav-link {{ request()->routeIs('admin.trash.*') ? 'active' : 'text-dark' }}">
                                <i class="bi bi-trash3 me-2"></i>Trash
                            </a>
                        </li>
                    @endif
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
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
