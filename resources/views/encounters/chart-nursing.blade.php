@use('App\Enums\OrderStatus')
@use('App\Support\Format')
<section class="panel" id="vitals">
    <div class="panel-head"><h2>علائم حیاتی</h2></div>
    <div class="table-scroll">
        <table aria-label="علائم حیاتی">
            <thead><tr><th>زمان / ثبت‌کننده</th><th>فشار خون</th><th>نبض</th><th>دما °C</th><th>اشباع ٪</th></tr></thead>
            <tbody>
            @forelse($vitals as $vital)
                <tr>
                    <td>{{ Format::date($vital->created_at) }}<small class="muted">{{ $vital->author_name }}</small></td>
                    <td><bdi>{{ Format::number($vital->systolic.'/'.$vital->diastolic) }}</bdi></td><td>{{ Format::number($vital->pulse) }}</td>
                    <td>{{ Format::number($vital->temperature) }}</td><td>{{ Format::number($vital->oxygen) }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="5">علائم حیاتی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($canNurse)
        <form class="panel-body stack" action="{{ route('chart.vital', $encounter) }}" method="post">
            @csrf
            <div class="field-grid three">
                @foreach([
                    'systolic' => ['فشار سیستولیک', 999, 1], 'diastolic' => ['فشار دیاستولیک', 999, 1],
                    'pulse' => ['نبض در دقیقه', 999, 1], 'temperature' => ['دما °C', 99, '0.1'], 'oxygen' => ['اشباع اکسیژن ٪', 100, 1],
                ] as $key => [$label, $max, $step])
                    <label class="field"><span>{{ $label }}</span><input type="number" name="{{ $key }}" min="0" max="{{ $max }}" step="{{ $step }}" value="{{ old($key) }}" required></label>
                @endforeach
            </div>
            <div><button class="button primary" type="submit">ثبت علائم حیاتی</button></div>
        </form>
    @endif
</section>
<section class="panel">
    <div class="panel-head"><h2>اقدامات پرستاری</h2></div>
    <div class="panel-body stack">
        @forelse($nursingActions as $action)
            <div class="compact-stack">
                <div class="cluster">
                    <span class="badge {{ $action->performed ? 'green' : 'amber' }}">{{ $action->performed ? 'انجام‌شده' : 'انجام‌نشده' }}</span>
                    <span class="small muted">{{ $action->author_name }} · {{ Format::date($action->created_at) }}</span>
                    @if($action->medical_order_id)<bdi class="id-text">{{ sprintf('ORD-%05d', $action->medical_order_id) }}</bdi>@endif
                </div>
                <div class="preserve-lines">{{ $action->details }}</div>
            </div>
        @empty
            <p class="muted">اقدام پرستاری ثبت نشده است.</p>
        @endforelse
        @if($canNurse)
            <form class="stack" action="{{ route('chart.nursing', $encounter) }}" method="post">
                @csrf
                <div class="field-grid">
                    <label class="field"><span>دستور مرتبط · اختیاری</span><select name="medical_order_id">
                        <option value="">اقدام عمومی</option>
                        @foreach($orders->reject(fn ($order) => $order->status === OrderStatus::Cancelled) as $order)
                            <option value="{{ $order->id }}" @selected(old('medical_order_id') == $order->id)>{{ $order->orderNumber() }} · {{ $order->name }}</option>
                        @endforeach
                    </select></label>
                    <label class="field"><span>وضعیت اقدام</span><select name="performed"><option value="1">انجام‌شده</option><option value="0" @selected(old('performed') === '0')>انجام‌نشده</option></select></label>
                    <label class="field wide"><span>شرح اقدام</span><textarea name="details" required maxlength="2000">{{ old('details') }}</textarea></label>
                </div>
                <div><button class="button primary" type="submit">ثبت اقدام پرستاری</button></div>
            </form>
        @endif
    </div>
</section>
