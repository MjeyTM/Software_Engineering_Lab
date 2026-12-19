<x-layout :title="'صف '.$type->label()">
    <x-page-heading :title="'صف '.auth()->user()->role->label()" subtitle="سفارش‌های فوری در ابتدای صف نمایش داده می‌شوند."/>
    <section class="panel">
        <form class="filters" action="{{ route('orders.queue') }}" method="get">
            <label class="field"><span>وضعیت سفارش</span><select name="status">
                <option value="pending" @selected($status === 'pending')>در انتظار اقدام یا بررسی</option>
                <option value="completed" @selected($status === 'completed')>تکمیل‌شده</option>
                <option value="cancelled" @selected($status === 'cancelled')>لغوشده</option>
                <option value="all" @selected($status === 'all')>همه سفارش‌ها</option>
            </select></label>
            <button type="submit" class="button primary">اعمال فیلتر</button>
        </form>
        <x-order-table :orders="$orders"/>
        {{ $orders->links() }}
    </section>
</x-layout>
