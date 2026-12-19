@use('App\Enums\Role')
@props(['title', 'standalone' => false])
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }} | بالین</title>
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/his.css') }}">
    <script defer src="{{ asset('assets/his.js') }}"></script>
</head>
<body>
@if($standalone || !auth()->check())
    {{ $slot }}
@else
    @php($actor = auth()->user())
    <a class="skip-link" href="#main">رفتن به محتوای اصلی</a>
    <div class="shell">
        <aside class="rail">
            <x-brand :href="route('dashboard')"/>
            <span class="rail-label">فضای کاری</span>
            <nav aria-label="منوی اصلی">
                <x-nav route="dashboard" icon="home">پیشخوان</x-nav>
                @if($actor->role === Role::Reception)
                    <x-nav route="patients.index" icon="people" match="patients.*">پرونده بیماران</x-nav>
                @endif
                @can('viewAny', App\Models\Encounter::class)
                    <x-nav route="encounters.index" icon="folder" match="encounters.*">{{ $actor->role === Role::Finance ? 'مراجعه‌ها و صورتحساب' : 'مراجعه‌ها' }}</x-nav>
                @endcan
                @if($actor->role->queue())
                    <x-nav route="orders.queue" icon="queue" match="orders.*">صف {{ $actor->role->label() }}</x-nav>
                @endif
                @if($actor->role === Role::Manager)
                    <x-nav route="reports.show" icon="report">گزارش‌ها</x-nav>
                @endif
                @if($actor->role === Role::Admin)
                    <x-nav route="admin.users" icon="people">کاربران و نقش‌ها</x-nav>
                    <x-nav route="admin.catalog" icon="settings">داده‌های پایه</x-nav>
                    <x-nav route="admin.audit" icon="audit">تاریخچه فعالیت‌ها</x-nav>
                @endif
            </nav>
            <div class="rail-foot"><a href="{{ asset('prototype/index.html') }}"><x-icon name="external"/> نمونه تعاملی</a></div>
        </aside>
        <div>
            <header class="topbar">
                <div class="topbar-inner">
                    <span class="badge green"><span class="status-dot"></span> محیط آموزشی</span>
                    <div class="cluster">
                        <div class="topbar-user">
                            <span class="avatar" aria-hidden="true">{{ mb_substr($actor->name, 0, 1) }}</span>
                            <span><strong>{{ $actor->name }}</strong><small>{{ $actor->role->label() }}@if($actor->can_publish_lab) · تأیید نتیجه @endif</small></span>
                        </div>
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button type="submit" class="button outline icon-only sm" aria-label="خروج از سامانه" title="خروج از سامانه"><x-icon name="logout"/></button>
                        </form>
                    </div>
                </div>
            </header>
            <main id="main" class="content">
                <x-flashes/>
                {{ $slot }}
            </main>
        </div>
    </div>
@endif
</body>
</html>
