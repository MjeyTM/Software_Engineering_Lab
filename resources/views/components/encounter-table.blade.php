@use('App\Support\Format')
@use('App\Enums\Role')
@props(['encounters'])
<div class="table-scroll">
    <table aria-label="فهرست مراجعه‌ها">
        <thead><tr><th>بیمار و شماره پرونده</th><th>مراجعه</th><th>بخش / تخت</th><th>زمان پذیرش</th><th>وضعیت</th><th><span class="sr-only">عملیات</span></th></tr></thead>
        <tbody>
        @forelse($encounters as $encounter)
            <tr>
                <td><strong>{{ $encounter->patient->fullName() }}</strong><small class="muted"><bdi class="id-text">{{ $encounter->patient->recordNumber() }}</bdi></small></td>
                <td>{{ $encounter->type->label() }}</td>
                <td>{{ $encounter->ward->name }} <small class="muted"><bdi class="id-text">{{ $encounter->bed?->code ?? '—' }}</bdi></small></td>
                <td class="numeric">{{ Format::date($encounter->admitted_at, 'm/d · H:i') }}</td>
                <td><span class="badge {{ $encounter->isOpen() ? 'green' : 'neutral' }}"><span class="status-dot"></span>{{ $encounter->isOpen() ? 'باز' : 'ترخیص‌شده' }}</span></td>
                <td class="actions-cell">
                    @if(auth()->user()->role === Role::Finance)
                        <a class="inline-link" href="{{ route('billing.show', $encounter) }}">صورتحساب</a>
                    @else
                        <a class="inline-link" href="{{ route('encounters.show', $encounter) }}">مشاهده</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">مراجعه‌ای در این فهرست وجود ندارد.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
