@use('App\Support\Format')
<x-layout title="تاریخچه فعالیت‌ها">
    <x-page-heading title="تاریخچه فعالیت‌ها" subtitle="کاربر، زمان و شرح عملیات حساس"/>
    <section class="panel">
        <form class="filters" action="{{ route('admin.audit') }}" method="get">
            <label class="field grow"><span>عملیات</span><select name="action">
                <option value="">همه عملیات</option>
                @foreach($actions as $key => $label)<option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>@endforeach
            </select></label>
            <label class="field grow"><span>کاربر</span><select name="user_id">
                <option value="">همه کاربران</option>
                @foreach($users as $user)<option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }}</option>@endforeach
            </select></label>
            <button type="submit" class="button primary">اعمال فیلتر</button>
        </form>
        <div class="table-scroll">
            <table aria-label="تاریخچه فعالیت‌ها">
                <thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>مرجع</th><th>جزئیات</th></tr></thead>
                <tbody>
                @forelse($events as $event)
                    <tr><td class="numeric">{{ Format::date($event->created_at, 'Y/m/d · H:i:s') }}</td>
                        <td>{{ $event->actor }}<small class="muted"><bdi class="id-text">{{ $event->email }}</bdi></small></td>
                        <td>{{ $actions[$event->action] ?? $event->action }}</td>
                        <td><bdi class="id-text">{{ $event->subject_type }}{{ $event->subject_id ? '#'.$event->subject_id : '' }}</bdi></td>
                        <td class="audit-details"><bdi dir="ltr">{{ $event->details ?? '—' }}</bdi></td></tr>
                @empty
                    <tr><td class="empty" colspan="5">رخدادی برای این فیلتر وجود ندارد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $events->links() }}
    </section>
</x-layout>
