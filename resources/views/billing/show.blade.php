@use('App\Support\Format')
<x-layout title="صورتحساب">
    <x-page-heading title="صورتحساب" :subtitle="$encounter->patient->fullName().' · '.$encounter->patient->recordNumber()" :back="route('encounters.index')" back-label="مراجعه‌ها">
        <x-slot:actions><button type="button" class="button outline" data-print><x-icon name="print"/> چاپ یا ذخیره PDF</button></x-slot:actions>
    </x-page-heading>
    <div class="metrics money-grid">
        <x-metric label="جمع خدمات" :value="Format::money($totals['total'])" icon="folder"/>
        <x-metric label="پرداخت‌شده" :value="Format::money($totals['paid'])" icon="activity"/>
        <x-metric label="مانده بدهی" :value="Format::money($totals['balance'])" icon="clock"/>
    </div>
    <div class="columns">
        <div class="stack">
            <section class="panel">
                <div class="panel-head"><h2>اقلام صورتحساب</h2><span class="badge blue">مراجعه {{ Format::number($encounter->id) }}</span></div>
                <div class="table-scroll">
                    <table aria-label="اقلام صورتحساب">
                        <thead><tr><th>خدمت</th><th>تعداد</th><th>تعرفه واحد</th><th>مبلغ</th></tr></thead>
                        <tbody>
                        @foreach($charges as $charge)
                            <tr><td>{{ $charge->description }}</td><td>{{ Format::number($charge->quantity) }}</td>
                                <td class="numeric">{{ Format::money($charge->unit_price) }}</td><td class="numeric">{{ Format::money($charge->quantity * $charge->unit_price) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>سوابق پرداخت</h2></div>
                <div class="table-scroll">
                    <table aria-label="سوابق پرداخت">
                        <thead><tr><th>زمان</th><th>روش</th><th>مبلغ</th><th>شناسه رسید</th></tr></thead>
                        <tbody>
                        @forelse($payments as $payment)
                            <tr><td class="numeric">{{ Format::date($payment->created_at) }}</td><td>{{ $methods[$payment->method] }}</td>
                                <td class="numeric">{{ Format::money($payment->amount) }}</td><td><bdi class="id-text">{{ $payment->reference }}</bdi></td></tr>
                        @empty
                            <tr><td class="empty" colspan="4">پرداختی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <aside class="panel no-print">
            <div class="panel-head"><h2>ثبت پرداخت</h2></div>
            @if($totals['balance'] > 0)
                <form class="panel-body stack" action="{{ route('billing.pay', $encounter) }}" method="post">
                    @csrf
                    <input type="hidden" name="reference" value="{{ $reference }}">
                    <label class="field"><span>مبلغ · ریال</span><input name="amount" type="number" min="1" max="{{ $totals['balance'] }}" value="{{ old('amount', $totals['balance']) }}" dir="ltr" required></label>
                    <label class="field"><span>روش پرداخت</span><select name="method">
                        @foreach($methods as $key => $method)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $method }}</option>@endforeach
                    </select></label>
                    <div><button class="button primary" type="submit">ثبت پرداخت</button></div>
                </form>
            @else
                <div class="panel-body"><p class="badge green">صورتحساب تسویه شده است.</p></div>
            @endif
        </aside>
    </div>
</x-layout>
