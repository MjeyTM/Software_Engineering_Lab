@props(['route', 'icon', 'match' => null])
<a class="nav-link" href="{{ route($route) }}" @if(request()->routeIs($match ?? $route)) aria-current="page" @endif>
    <x-icon :name="$icon"/><span>{{ $slot }}</span>
</a>
