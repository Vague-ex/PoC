<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'ASSET' }} &middot; ASSET v2</title>
<link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
@stack('head')
</head>
<body>
<nav class="nav">
  <a href="{{ route('home') }}" class="logo"><span class="a">AS</span><span class="b">SET</span><span class="sub">CAGAYAN STATE UNIVERSITY</span></a>
  <form action="{{ route('search') }}" method="get">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search">
    <button class="btn">Search</button>
  </form>
  <div class="right">
    @guest
      <a href="{{ route('login') }}">LOGIN</a>
      <a href="{{ route('register') }}">REGISTER</a>
    @else
      <details class="menu">
        <summary>
          <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
          <span>{{ auth()->user()->name }} &#9662;</span>
        </summary>
        <div class="drop">
          <a href="{{ route('profile') }}">My Profile</a>
          <a href="{{ route('search') }}">Browse Holdings</a>
          @if (auth()->user()->isStaff())
            <a href="{{ route('dashboard') }}">Dashboard</a>
          @endif
          <a href="{{ route('deposit') }}">Submit a Paper</a>
          <a href="{{ route('publications') }}">Publications</a>
          @if (auth()->user()->isStaff())
            <a href="{{ route('reports') }}">Archive Composition</a>
          @endif
          @if (auth()->user()->isAdmin())
            <a href="{{ route('backups') }}">Backup &amp; Restoration</a>
            <a href="{{ route('logs') }}">System Logs</a>
          @endif
          <hr>
          <form method="post" action="{{ route('logout') }}">@csrf
            <button type="submit" style="all:unset;display:block;padding:7px 16px;width:100%;cursor:pointer">Logout</button>
          </form>
        </div>
      </details>
    @endguest
  </div>
</nav>
<main class="wrap{{ !empty($wide) ? ' wrap-wide' : '' }}">
@foreach (['success' => 'success', 'error' => 'error', 'warn' => 'warn'] as $key => $class)
  @if (session($key))
    <div class="flash {{ $class }}">{!! session($key) !!}</div>
  @endif
@endforeach
@if ($errors->any())
  <div class="flash error">{{ $errors->first() }}</div>
@endif

{{ $slot ?? '' }}
@yield('content')
</main>
<footer>
  <span>&copy; {{ date('Y') }} Cagayan State University &ndash; Aparri Campus. All rights reserved.</span>
  <span>ASSET v2 &ndash; Enhanced Research Archive</span>
</footer>
</body>
</html>
