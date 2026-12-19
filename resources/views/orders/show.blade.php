@use('App\Enums\OrderStatus')
@use('App\Enums\ServiceType')
@use('App\Support\Format')
@php($patient = $order->encounter->patient)
<x-layout :title="$order->name">
    <x-page-heading :title="$order->name" :subtitle="$order->orderNumber().' · '.$patient->fullName()" :back="route('orders.queue')" back-label="صف سفارش‌ها">
        <x-slot:actions>
            @if($order->urgent)<span class="badge red">فوری</span>@endif
            <span class="badge {{ $order->status->tone() }}"><span class="status-dot"></span>{{ $order->queueLabel() }}</span>
        </x-slot:actions>
    </x-page-heading>
    <div class="columns">
        <div class="stack">
            @if($order->status === OrderStatus::Completed)
                <section class="panel panel-highlight">
                    <div class="panel-head"><h2>{{ $order->queueLabel() }}</h2><span class="muted small">{{ Format::date($order->completed_at) }}</span></div>
                    <div class="panel-body">
                        @if($order->type === ServiceType::Medication)
                            <p>تعداد تحویل‌شده {{ Format::number($order->quantity) }}</p>
                        @else
                            <div class="result-text preserve-lines">{{ $order->result }}</div>
                        @endif
                    </div>
                </section>
            @elseif($order->status === OrderStatus::Cancelled)
                <section class="panel">
                    <div class="panel-head"><h2>دستور لغوشده</h2></div>
                    <div class="panel-body preserve-lines">{{ $order->cancellation_reason }}</div>
                </section>
            @elseif($order->type === ServiceType::Lab)
                @if($order->status === OrderStatus::Draft)
                    <section class="panel panel-highlight">
                        <div class="panel-head"><h2>پیش‌نویس ذخیره‌شده</h2><span class="badge amber">در انتظار تأیید</span></div>
                        <div class="panel-body stack">
                            <div class="result-text preserve-lines">{{ $order->result }}</div>
                            @can('publish', $order)
                                <form action="{{ route('orders.publish', $order) }}" method="post">
                                    @csrf
                                    <input type="hidden" name="version" value="{{ $order->result_version }}">
                                    <button class="button primary" type="submit">تأیید و انتشار نتیجه</button>
                                </form>
                            @else
                                <p class="small muted">کاربر دارای مجوز انتشار باید این پیش‌نویس را تأیید کند.</p>
                            @endcan
                        </div>
                    </section>
                @endif
                <section class="panel">
                    <div class="panel-head"><h2>ثبت نتیجه آزمایش</h2></div>
                    <form class="panel-body stack" method="post" action="{{ route('orders.draft', $order) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $order->result_version }}">
                        <label class="field"><span>شناسه یکتای نمونه</span><input name="sample_code" dir="ltr" value="{{ old('sample_code', $order->sample_code) }}" maxlength="24" placeholder="SAMPLE-101" required></label>
                        <label class="field"><span>متن نتیجه</span><textarea name="result" maxlength="8000" required>{{ old('result', $order->result) }}</textarea></label>
                        <div><button class="button primary" type="submit">ذخیره پیش‌نویس</button></div>
                    </form>
                </section>
                <section class="panel">
                    <div class="panel-head"><h2>اولویت آزمایش</h2></div>
                    <form class="panel-body dashboard-search" action="{{ route('orders.priority', $order) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <label class="field"><span>اولویت صف</span><select name="urgent">
                            <option value="0" @selected(!$order->urgent)>عادی</option><option value="1" @selected($order->urgent)>فوری</option>
                        </select></label>
                        <button class="button" type="submit">ذخیره اولویت</button>
                    </form>
                </section>
            @elseif($order->type === ServiceType::Imaging)
                <section class="panel panel-highlight">
                    <div class="panel-head"><h2>ثبت گزارش تصویربرداری</h2></div>
                    <form class="panel-body stack" action="{{ route('orders.report', $order) }}" method="post">
                        @csrf
                        <label class="field"><span>متن گزارش نهایی</span><textarea name="result" maxlength="8000" required>{{ old('result') }}</textarea></label>
                        <div><button class="button primary" type="submit">ثبت گزارش در پرونده</button></div>
                    </form>
                </section>
            @elseif($order->type === ServiceType::Medication)
                <section class="panel panel-highlight">
                    <div class="panel-head"><h2>تحویل نسخه</h2></div>
                    <form class="panel-body stack" action="{{ route('orders.dispense', $order) }}" method="post">
                        @csrf
                        @if($patient->allergies)<div class="alert warning"><strong>حساسیت ثبت‌شده</strong> <span class="preserve-lines">{{ $patient->allergies }}</span></div>@endif
                        <label class="field"><span>تعداد تحویلی · مطابق نسخه</span><input name="quantity" type="number" value="{{ old('quantity', $order->quantity) }}" min="1" required></label>
                        <div><button class="button primary" type="submit">ثبت تحویل دارو</button></div>
                    </form>
                </section>
            @endif
        </div>
        <aside class="panel">
            <div class="panel-head"><h2>مشخصات سفارش</h2></div>
            <div class="panel-body stack">
                <dl class="info-list">
                    <div><dt>بیمار</dt><dd>{{ $patient->fullName() }}</dd></div>
                    <div><dt>شماره پرونده</dt><dd><bdi class="id-text">{{ $patient->recordNumber() }}</bdi></dd></div>
                    <div><dt>بخش</dt><dd>{{ $order->encounter->ward->name }}</dd></div>
                    <div><dt>پزشک ثبت‌کننده</dt><dd>{{ $order->doctor->name }}</dd></div>
                    <div><dt>زمان دستور</dt><dd>{{ Format::date($order->created_at) }}</dd></div>
                    <div><dt>تعداد</dt><dd>{{ Format::number($order->quantity) }}</dd></div>
                    @if($order->sample_code)<div><dt>شناسه نمونه</dt><dd><bdi class="id-text">{{ $order->sample_code }}</bdi></dd></div>@endif
                </dl>
                @if($order->instructions)
                    <div class="compact-stack"><h3>شرح دستور</h3><div class="preserve-lines">{{ $order->instructions }}</div></div>
                @endif
            </div>
        </aside>
    </div>
</x-layout>
