@use('App\Support\Format')
@use('App\Enums\EncounterType')
<x-layout :title="$patient->fullName()">
    <x-page-heading :title="$patient->fullName()" :back="route('patients.index')" back-label="پرونده بیماران">
        <x-slot:actions><span class="badge blue"><bdi class="id-text">{{ $patient->recordNumber() }}</bdi></span></x-slot:actions>
    </x-page-heading>
    <div class="columns">
        <div class="stack">
            <section class="panel">
                <div class="panel-head"><h2>سوابق مراجعه</h2></div>
                <x-encounter-table :encounters="$encounters"/>
            </section>
            @unless($open)
                <section class="panel panel-highlight">
                    <div class="panel-head"><div><h2>ثبت مراجعه</h2><p>برای بستری، تخت آزاد را از همان بخش انتخاب کنید.</p></div></div>
                    <form class="panel-body stack" action="{{ route('encounters.store', $patient) }}" method="post">
                        @csrf
                        <div class="field-grid">
                            <label class="field"><span>نوع مراجعه</span><select name="type" required>
                                @foreach(EncounterType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select></label>
                            <label class="field"><span>بخش</span><select name="ward_id" required>
                                <option value="">انتخاب بخش</option>
                                @foreach($wards as $ward)<option value="{{ $ward->id }}" @selected(old('ward_id') == $ward->id)>{{ $ward->name }}</option>@endforeach
                            </select></label>
                            <label class="field"><span>پزشک مسئول</span><select name="doctor_id" required>
                                <option value="">انتخاب پزشک</option>
                                @foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected(old('doctor_id') == $doctor->id)>{{ $doctor->name }}</option>@endforeach
                            </select></label>
                            <label class="field"><span>تخت</span><select name="bed_id">
                                <option value="">بدون تخت</option>
                                @foreach($beds as $bed)<option value="{{ $bed->id }}" @selected(old('bed_id') == $bed->id)>{{ $bed->ward->name }} · {{ $bed->code }}</option>@endforeach
                            </select></label>
                        </div>
                        <div class="form-actions"><button class="button primary" type="submit">ثبت مراجعه</button></div>
                    </form>
                </section>
            @endunless
        </div>
        <aside class="panel">
            <div class="panel-head"><h2>اطلاعات هویتی</h2></div>
            <div class="panel-body">
                <dl class="info-list">
                    <div><dt>کد ملی</dt><dd><bdi class="id-text">{{ $patient->national_id }}</bdi></dd></div>
                    <div><dt>تولد · میلادی</dt><dd>{{ Format::number($patient->birth_date->format('Y/m/d')) }}</dd></div>
                    <div><dt>شماره تماس</dt><dd><bdi dir="ltr">{{ $patient->phone ?? '—' }}</bdi></dd></div>
                    <div><dt>تاریخ تشکیل پرونده</dt><dd>{{ Format::date($patient->created_at, 'Y/m/d') }}</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</x-layout>
