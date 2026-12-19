@use('App\Enums\Role')
<x-layout title="کاربران و نقش‌ها">
    <x-page-heading title="کاربران و نقش‌ها" subtitle="مجوز انتشار نتیجه را فقط برای بازبین آزمایشگاه فعال کنید."/>
    <div class="columns">
        <section class="panel">
            <div class="panel-head"><h2>حساب‌های کاربری</h2></div>
            <div class="panel-body stack">
                @foreach($users as $account)
                    <details class="fold">
                        <summary>{{ $account->name }} · {{ $account->role->label() }}
                            <span class="badge {{ $account->active ? 'green' : 'neutral' }}">{{ $account->active ? 'فعال' : 'غیرفعال' }}</span>
                            @if($account->can_publish_lab)<span class="badge blue">مجوز انتشار</span>@endif
                        </summary>
                        <form class="stack" action="{{ route('admin.users.update', $account) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="version" value="{{ $account->version }}">
                            @include('admin.user-fields', ['account' => $account])
                            <div><button class="button primary sm" type="submit">ذخیره تنظیمات حساب</button></div>
                        </form>
                    </details>
                @endforeach
            </div>
            {{ $users->links() }}
        </section>
        <aside class="panel panel-highlight">
            <div class="panel-head"><h2>کاربر جدید</h2></div>
            <form class="panel-body stack" action="{{ route('admin.users.store') }}" method="post">
                @csrf
                @include('admin.user-fields', ['account' => null])
                <div><button class="button primary" type="submit">ایجاد کاربر</button></div>
            </form>
        </aside>
    </div>
</x-layout>
