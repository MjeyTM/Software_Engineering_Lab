@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'بازگشت'])
<header class="page-heading">
    <div>
        @if($back)<a class="back-link" href="{{ $back }}"><x-icon name="back"/> {{ $backLabel }}</a>@endif
        <h1>{{ $title }}</h1>
        @if($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="cluster no-print">{{ $actions }}</div>@endisset
</header>
