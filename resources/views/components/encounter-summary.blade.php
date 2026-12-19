@use('App\Support\Format')
@props(['encounter'])
<section class="panel">
    <div class="panel-head"><h2>مشخصات مراجعه</h2><span class="badge {{ $encounter->isOpen() ? 'green' : 'neutral' }}">{{ $encounter->isOpen() ? 'باز' : 'ترخیص‌شده' }}</span></div>
    <div class="panel-body">
        <dl class="info-list">
            <div><dt>شماره پرونده</dt><dd><bdi class="id-text">{{ $encounter->patient->recordNumber() }}</bdi></dd></div>
            <div><dt>شماره مراجعه</dt><dd>{{ Format::number($encounter->id) }}</dd></div>
            <div><dt>نوع مراجعه</dt><dd>{{ $encounter->type->label() }}</dd></div>
            <div><dt>بخش و تخت</dt><dd>{{ $encounter->ward->name }} · <bdi class="id-text">{{ $encounter->bed?->code ?? '—' }}</bdi></dd></div>
            <div><dt>پزشک مسئول</dt><dd>{{ $encounter->doctor->name }}</dd></div>
            <div><dt>زمان پذیرش</dt><dd>{{ Format::date($encounter->admitted_at) }}</dd></div>
            @if($encounter->discharged_at)<div><dt>زمان ترخیص</dt><dd>{{ Format::date($encounter->discharged_at) }}</dd></div>@endif
        </dl>
    </div>
</section>
