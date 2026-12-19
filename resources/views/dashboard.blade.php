@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $actor = auth()->user();
    $role = $actor->role;
    [$action, $actionLabel, $actionIcon] = match ($role) {
        Role::Reception => [route('patients.create'), 'ثبت بیمار جدید', 'add'],
        Role::Lab, Role::Imaging, Role::Pharmacy => [route('orders.queue'), 'باز کردن صف کار', 'queue'],
        Role::Finance => [route('encounters.index'), 'فهرست صورتحساب‌ها', 'folder'],
        Role::Admin => [route('admin.users'), 'مدیریت کاربران', 'people'],
        Role::Manager => [route('reports.show'), 'گزارش بخش‌ها', 'report'],
        default => [route('encounters.index'), 'مشاهده مراجعه‌ها', 'folder'],
    };
    $description = match ($role) {
        Role::Reception => 'جست‌وجوی پرونده، ثبت مراجعه و تخصیص تخت',
        Role::Doctor => 'پرونده‌های تخصیص‌یافته، دستورات پزشکی و نتایج نهایی',
        Role::Nurse => 'مراجعه‌های بخش، علائم حیاتی و اقدامات پرستاری',
        Role::Lab => $actor->can_publish_lab ? 'بازبینی پیش‌نویس‌ها و انتشار نتیجه در پرونده' : 'اولویت‌بندی سفارش‌ها و ثبت پیش‌نویس نتایج',
        Role::Imaging => 'سفارش‌های تصویربرداری و ثبت گزارش متنی',
        Role::Pharmacy => 'بررسی نسخه‌های فعال و ثبت تحویل دارو',
        Role::Finance => 'صورتحساب خدمات، دریافت‌ها و مانده بدهی',
        Role::Manager => 'آمار مراجعه، ترخیص و ظرفیت بخش‌ها',
        Role::Admin => 'مدیریت نقش‌ها، تعرفه خدمات و تاریخچه فعالیت‌ها',
    };
@endphp
<x-layout title="پیشخوان">
    <section class="hero">
        <div>
            <span class="hero-date"><x-icon name="calendar"/> {{ Format::date(now(), 'Y/m/d') }} <span>·</span> {{ $role->label() }}</span>
            <h1>پیشخوان {{ $role->label() }}</h1>
            <p>{{ $description }}</p>
        </div>
        <a class="button primary" href="{{ $action }}"><x-icon :name="$actionIcon"/> {{ $actionLabel }}</a>
    </section>
    <div class="metrics">
        @foreach($stats as $label => $value)
            <x-metric :label="$label" :value="Format::number($value)" :icon="['folder','clock','activity','people'][$loop->index]"/>
        @endforeach
    </div>

    <div class="columns">
        <div class="stack">
            @if($role === Role::Reception)
                <section class="panel panel-highlight">
                    <div class="panel-head"><div><h2>جست‌وجوی بیمار</h2><p>برای جلوگیری از ایجاد پرونده تکراری، ابتدا جست‌وجو کنید.</p></div></div>
                    <form class="panel-body dashboard-search" method="get" action="{{ route('patients.index') }}">
                        <label class="field"><span class="sr-only">کد ملی یا شماره پرونده</span>
                            <input name="q" placeholder="کد ملی، شماره پرونده یا نام بیمار" required>
                        </label>
                        <button class="button primary" type="submit"><x-icon name="search"/> جست‌وجو</button>
                    </form>
                </section>
            @endif
            @if($type)
                <section class="panel">
                    <header class="panel-head"><h2>سفارش‌های در انتظار</h2><a class="inline-link" href="{{ route('orders.queue') }}">همه سفارش‌ها <x-icon name="arrow"/></a></header>
                    <x-order-table :orders="$orders"/>
                </section>
            @elseif(in_array($role, [Role::Reception, Role::Doctor, Role::Nurse, Role::Finance], true))
                <section class="panel">
                    <header class="panel-head"><h2>مراجعه‌های باز</h2><a class="inline-link" href="{{ route('encounters.index') }}">همه مراجعه‌ها <x-icon name="arrow"/></a></header>
                    <x-encounter-table :encounters="$encounters"/>
                </section>
            @elseif($role === Role::Admin)
                <section class="panel">
                    <div class="panel-head"><h2>مدیریت سامانه</h2></div>
                    <div class="panel-body stack">
                        <a class="inline-link" href="{{ route('admin.users') }}">کاربران و نقش‌ها</a>
                        <a class="inline-link" href="{{ route('admin.catalog') }}">بخش‌ها، تخت‌ها و تعرفه خدمات</a>
                        <a class="inline-link" href="{{ route('admin.audit') }}">تاریخچه فعالیت‌ها</a>
                    </div>
                </section>
            @elseif($role === Role::Manager)
                <section class="panel">
                    <div class="panel-head"><h2>آمار واحدها</h2></div>
                    <div class="panel-body"><p>مراجعه‌ها و ترخیص‌های هر بخش را در یک بازه زمانی بررسی و گزارش CSV را دریافت کنید.</p></div>
                </section>
            @endif
        </div>

        @if($wards->isNotEmpty())
            <div class="stack">
                <section class="panel">
                    <div class="panel-head"><div><h2>ظرفیت تخت‌ها</h2><p>اشغال فعلی به تفکیک بخش</p></div><span class="metric-icon"><x-icon name="bed"/></span></div>
                    <div class="panel-body bed-meter">
                        @foreach($wards->where('active_beds', '>', 0) as $ward)
                            <div class="bed-row">
                                <div class="cluster spread"><span class="bed-label">{{ $ward->name }}</span>
                                    <span class="small muted">{{ Format::number($ward->occupied_beds) }} از {{ Format::number($ward->active_beds) }} تخت</span></div>
                                <progress class="ward-progress" value="{{ $ward->occupied_beds }}" max="{{ $ward->active_beds }}" aria-label="اشغال تخت‌های بخش {{ $ward->name }}"></progress>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        @elseif(in_array($role, [Role::Doctor, Role::Nurse], true))
            <section class="panel">
                <div class="panel-head"><h2>دستورهای باز</h2></div>
                <div class="panel-body">
                    @forelse($activeOrders as $label => $count)
                        <div class="list-row"><span>{{ $label }}</span><span class="badge blue">{{ Format::number($count) }}</span></div>
                    @empty
                        <p class="muted">دستور باز وجود ندارد.</p>
                    @endforelse
                </div>
            </section>
        @elseif($type)
            <section class="panel">
                <div class="panel-head"><h2>ترتیب صف</h2></div>
                <div class="panel-body"><p class="muted">سفارش‌های فوری در ابتدای صف هستند. سفارش‌های هم‌اولویت بر اساس زمان ثبت نمایش داده می‌شوند.</p></div>
            </section>
        @endif
    </div>
</x-layout>
