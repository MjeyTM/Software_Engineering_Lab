@use('App\Support\Format')
@props(['orders'])
<div class="table-scroll">
    <table aria-label="فهرست سفارش‌ها">
        <thead><tr><th>سفارش</th><th>بیمار</th><th>زمان ثبت</th><th>اولویت</th><th>وضعیت</th><th><span class="sr-only">عملیات</span></th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td><strong>{{ $order->name }}</strong><small class="muted"><bdi class="id-text">{{ $order->orderNumber() }}</bdi></small></td>
                <td>{{ $order->encounter->patient->fullName() }}<small class="muted">{{ $order->encounter->ward->name }}</small></td>
                <td class="numeric">{{ Format::date($order->created_at, 'm/d · H:i') }}</td>
                <td><span class="badge {{ $order->urgent ? 'red' : 'neutral' }}">{{ $order->urgent ? 'فوری' : 'عادی' }}</span></td>
                <td><span class="badge {{ $order->status->tone() }}"><span class="status-dot"></span>{{ $order->queueLabel() }}</span></td>
                <td class="actions-cell"><a class="inline-link" href="{{ route('orders.show', $order) }}">جزئیات</a></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">سفارشی با این وضعیت وجود ندارد.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
