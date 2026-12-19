<x-layout title="ورود کارکنان" standalone>
    <div class="login-shell">
        <section class="login-brand">
            <x-brand :href="route('login')"/>
            <div>
                <h1>سامانه اطلاعات بیمارستانی</h1>
                <p>فضای کاری پذیرش و بخش‌های درمانی، از تشکیل پرونده تا ترخیص بیمار.</p>
            </div>
            <div class="login-sequence"><span>پذیرش</span><x-icon name="arrow"/><span>پرونده و خدمات</span><x-icon name="arrow"/><span>صورتحساب و ترخیص</span></div>
        </section>
        <main class="login-main">
            <div class="login-inner">
                <div class="cluster spread"><h2>ورود کارکنان</h2><span class="badge green"><span class="status-dot"></span> محیط آموزشی</span></div>
                <form class="login-form stack" action="{{ route('login.store') }}" method="post">
                    @csrf
                    <x-flashes/>
                    <label class="field"><span>ایمیل سازمانی</span>
                        <input id="login-email" type="email" name="email" dir="ltr" value="{{ old('email', $email) }}" placeholder="reception@his.test" autocomplete="username" required>
                    </label>
                    <label class="field"><span>گذرواژه</span>
                        <input id="login-password" type="password" name="password" dir="ltr" autocomplete="current-password" required>
                    </label>
                    <button class="button primary" type="submit">ورود به پیشخوان <x-icon name="arrow"/></button>
                </form>
                <section class="panel">
                    <div class="panel-head"><h3>حساب‌های نمایشی</h3><span class="muted small">گذرواژه <bdi class="id-text">his-demo-1405</bdi></span></div>
                    <div class="panel-body demo-accounts">
                        @foreach($accounts as $account => $label)
                            <button type="button" class="button outline sm" data-account="{{ $account }}@his.test">{{ $label }}</button>
                        @endforeach
                    </div>
                </section>
                <p class="small"><a class="back-link" href="{{ asset('prototype/index.html') }}"><x-icon name="external"/> باز کردن نمونه تعاملی</a></p>
            </div>
        </main>
    </div>
</x-layout>
