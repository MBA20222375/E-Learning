<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">

        <li class="nav-item">
            <a class="nav-link {{ request()->is('dashboard') ? '' : 'collapsed' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="nav-heading">My Learning</li>

        <li class="nav-item">
            <a class="nav-link {{ request()->is('my-courses') ? '' : 'collapsed' }}" href="{{ route('my-courses') }}">
                <i class="bi bi-book"></i>
                <span>My Courses</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->is('my-courses') ? '' : 'collapsed' }}" href="{{ route('my-courses') }}">
                <i class="bi bi-play-circle"></i>
                <span>Continue Learning</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->is('my-certificates') ? '' : 'collapsed' }}" href="{{ route('certificates.index') }}">
                <i class="bi bi-award"></i>
                <span>Certificates</span>
            </a>
        </li>

        <li class="nav-heading">Account</li>

        <li class="nav-item">
            <a class="nav-link {{ request()->is('profile') ? '' : 'collapsed' }}" href="{{ route('profile') }}">
                <i class="bi bi-person"></i>
                <span>Profile</span>
            </a>
        </li>

    </ul>
</aside>
