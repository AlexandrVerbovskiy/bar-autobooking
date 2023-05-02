<header>
    @if (auth()->check())
        <div class="topbar d-flex align-items-center">
            <nav class="navbar navbar-expand">
                <div class="top-menu">
                    <ul class="navbar-nav align-items-center">
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page"
                               href="{{url("/accounts")}}">{{auth()->user()->email}}</a>
                        </li>
                    </ul>
                </div>
                <div class="user-box ms-auto">
                    <a class="nav-link @if(Request::segment(1) == 'accounts') active @endif"
                       href="{{url("/accounts")}}">Accounts</a>
                    <a class="nav-link @if(Request::segment(1) == 'logs') active @endif"
                       href="{{url("/logs")}}">Logs</a>
                    <a class="nav-link @if(Request::segment(1) == 'settings') active @endif"
                       href="{{url("/settings")}}">Settings</a>
                    <a class="nav-link @if(Request::segment(1) == 'info') active @endif"
                       href="{{url("/info")}}">Info</a>
                    <a class="nav-link @if(Request::segment(1) == 'logout') active @endif"
                       href="{{url("/logout")}}"
                       type="submit">Logout</a>
                </div>
            </nav>
        </div>
    @endif
</header>
