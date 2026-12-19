@use('App\Enums\OrderStatus')
@use('App\Support\Format')
<section class="panel">
    <div class="panel-head"><div><h2>دستورها و نتایج</h2><p>نتیجه پس از تأیید در همین بخش نمایش داده می‌شود.</p></div></div>
    <div class="panel-body stack">
        @forelse($orders as $order)
            <article class="order-record">
                <div class="cluster spread">
                    <div><strong>{{ $order->name }}</strong> · <bdi class="id-text muted">{{ $order->orderNumber() }}</bdi></div>
                    <div class="cluster">
                        @if($order->urgent)<span class="badge red">فوری</span>@endif
                        <span class="badge {{ $order->status->tone() }}">{{ $order->queueLabel() }}</span>
                    </div>
                </div>
                <div class="small muted">{{ $order->type->label() }} · {{ $order->doctor->name }} · {{ Format::date($order->created_at) }} · تعداد {{ Format::number($order->quantity) }}</div>
                @if($order->instructions)<div class="preserve-lines">{{ $order->instructions }}</div>@endif
                @if($order->status === OrderStatus::Completed)
                    @if($order->result !== null)<div class="result-text preserve-lines">{{ $order->result }}</div>@endif
                    <span class="small muted">زمان تکمیل {{ Format::date($order->completed_at) }}</span>
                @endif
                @if($order->status === OrderStatus::Cancelled)
                    <p class="preserve-lines"><strong>دلیل لغو</strong> {{ $order->cancellation_reason }}</p>
                @endif
                @if($canEdit && $order->isPending())
                    <details class="fold">
                        <summary>لغو دستور</summary>
                        <form class="stack" action="{{ route('orders.cancel', $order) }}" method="post">
                            @csrf
                            <label class="field"><span>دلیل لغو</span><input name="reason" required maxlength="1000"></label>
                            <div><button class="button danger sm" type="submit">تأیید لغو دستور</button></div>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p class="muted">دستوری برای این مراجعه ثبت نشده است.</p>
        @endforelse
    </div>
</section>
@if($canEdit)
    <section class="panel panel-highlight" id="new-order">
        <div class="panel-head"><h2>دستور جدید</h2></div>
        <form class="panel-body stack" action="{{ route('orders.store', $encounter) }}" method="post">
            @csrf
            <div class="field-grid">
                <label class="field"><span>خدمت</span><select name="service_id" required>
                    <option value="">انتخاب خدمت</option>
                    @foreach($services->groupBy(fn ($service) => $service->type->label()) as $label => $group)
                        <optgroup label="{{ $label }}">
                        @foreach($group as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select></label>
                <label class="field"><span>تعداد · برای نسخه دارویی</span><input type="number" name="quantity" min="1" max="1000" value="{{ old('quantity', '1') }}"></label>
                <label class="field wide"><span>شرح دستور · الزامی برای دارو</span><textarea name="instructions" maxlength="3000">{{ old('instructions') }}</textarea></label>
            </div>
            <label class="check"><input type="checkbox" name="urgent" value="1" @checked(old('urgent'))> اولویت فوری</label>
            <div><button class="button primary" type="submit">ثبت دستور</button></div>
        </form>
    </section>
@endif
