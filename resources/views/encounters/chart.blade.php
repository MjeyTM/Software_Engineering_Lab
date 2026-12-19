@use('App\Enums\Role')
@use('App\Support\Format')
@php($canEdit = $encounter->isOpen() && auth()->user()->role === Role::Doctor)
@php($canNurse = $encounter->isOpen() && auth()->user()->role === Role::Nurse)
<x-layout :title="$encounter->patient->fullName()">
    <x-page-heading :title="$encounter->patient->fullName()"
        :subtitle="'پرونده بالینی · '.$encounter->patient->recordNumber()"
        :back="route('encounters.index')" back-label="مراجعه‌ها">
        <x-slot:actions>
            @if($canEdit)<a class="button primary" href="#new-order"><x-icon name="add"/> ثبت دستور</a><a class="button outline" href="#discharge">ترخیص</a>@endif
            @if($canNurse)<a class="button primary" href="#vitals"><x-icon name="activity"/> ثبت علائم حیاتی</a>@endif
            @unless($encounter->isOpen())<a class="button outline" href="{{ route('encounters.discharge-document', $encounter) }}"><x-icon name="print"/> برگه ترخیص</a>@endunless
        </x-slot:actions>
    </x-page-heading>
    @if($encounter->patient->allergies)
        <div class="alert warning"><strong>حساسیت‌های ثبت‌شده</strong> <span class="preserve-lines">{{ $encounter->patient->allergies }}</span></div>
    @endif
    <div class="columns">
        <div class="stack">
            @include('encounters.chart-orders')
            @include('encounters.chart-nursing')
            <section class="panel">
                <div class="panel-head"><h2>یادداشت‌ها و تشخیص‌ها</h2></div>
                <div class="panel-body stack">
                    @forelse($clinicalEntries as $entry)
                        <div class="compact-stack">
                            <div class="cluster"><span class="badge blue">{{ $entry->kind === 'diagnosis' ? 'تشخیص' : 'یادداشت' }}</span>
                                <span class="small muted">{{ $entry->author_name }} · {{ Format::date($entry->created_at) }}</span></div>
                            <div class="preserve-lines">{{ $entry->body }}</div>
                        </div>
                    @empty
                        <p class="muted">یادداشت بالینی برای این مراجعه ثبت نشده است.</p>
                    @endforelse
                    @if($canEdit)
                        <form class="stack" action="{{ route('chart.note', $encounter) }}" method="post">
                            @csrf
                            <div class="field-grid">
                                <label class="field"><span>نوع ثبت</span><select name="kind"><option value="note">یادداشت</option><option value="diagnosis">تشخیص</option></select></label>
                                <label class="field wide"><span>متن یادداشت یا تشخیص</span><textarea name="body" required maxlength="5000">{{ old('body') }}</textarea></label>
                            </div>
                            <div><button class="button" type="submit">ذخیره یادداشت</button></div>
                        </form>
                    @endif
                </div>
            </section>
            @if(auth()->user()->role === Role::Doctor)
                <section class="panel">
                    <div class="panel-head"><h2>سوابق مراجعه‌های بسته‌شده</h2></div>
                    <div class="panel-body stack">
                        @forelse($previousEntries as $entry)
                            <div class="compact-stack"><span class="small muted">{{ $entry->kind === 'diagnosis' ? 'تشخیص پیشین' : 'یادداشت پیشین' }} · {{ Format::date($entry->created_at) }}</span><div class="preserve-lines">{{ $entry->body }}</div></div>
                        @empty
                            <p class="muted">سابقه تشخیص یا یادداشت وجود ندارد.</p>
                        @endforelse
                        @foreach($previousResults as $order)
                            <div class="compact-stack"><strong>{{ $order->name }}</strong><span class="small muted">{{ Format::date($order->completed_at) }}</span><div class="preserve-lines">{{ $order->result }}</div></div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="stack">
            <x-encounter-summary :encounter="$encounter"/>
            @if($canEdit)
                <section class="panel">
                    <div class="panel-head"><h2>حساسیت‌ها</h2></div>
                    <form class="panel-body stack" action="{{ route('chart.allergies', $encounter) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="version" value="{{ $encounter->patient->allergy_version }}">
                        <label class="field"><span>حساسیت‌های ثبت‌شده</span><textarea name="allergies" maxlength="2000">{{ $encounter->patient->allergies }}</textarea></label>
                        <div><button class="button" type="submit">به‌روزرسانی حساسیت‌ها</button></div>
                    </form>
                </section>
                <section class="panel" id="discharge">
                    <div class="panel-head"><div><h2>ترخیص</h2><p>برای بستن مراجعه ابتدا دستورهای باز را تعیین تکلیف کنید.</p></div></div>
                    <form class="panel-body stack" action="{{ route('encounters.discharge', $encounter) }}" method="post">
                        @csrf
                        <label class="field"><span>خلاصه ترخیص و پیگیری</span><textarea name="summary" required minlength="8" maxlength="5000">{{ old('summary') }}</textarea></label>
                        <div><button class="button primary" type="submit">ثبت ترخیص و بستن مراجعه</button></div>
                    </form>
                </section>
            @endif
        </aside>
    </div>
</x-layout>
