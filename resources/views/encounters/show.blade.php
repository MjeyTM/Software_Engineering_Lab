@use('App\Enums\Role')
@use('App\Enums\EncounterType')
<x-layout :title="$encounter->patient->fullName()">
    <x-page-heading :title="$encounter->patient->fullName()" :back="route('encounters.index')" back-label="مراجعه‌ها">
        <x-slot:actions>
            @if(auth()->user()->role === Role::Reception)
                <a class="button outline" href="{{ route('patients.show', $encounter->patient) }}">اطلاعات هویتی</a>
            @endif
            @can('invoice', $encounter)
                <a class="button primary" href="{{ route('billing.show', $encounter) }}">مشاهده صورتحساب</a>
            @endcan
        </x-slot:actions>
    </x-page-heading>
    <div class="columns equal">
        <x-encounter-summary :encounter="$encounter"/>
        @if(auth()->user()->role === Role::Reception && $encounter->isOpen())
            <section class="panel panel-highlight">
                <div class="panel-head"><h2>تغییر تخصیص پزشک یا تخت</h2></div>
                <form class="panel-body stack" method="post" action="{{ route('encounters.assignment', $encounter) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="version" value="{{ $encounter->assignment_version }}">
                    <label class="field"><span>پزشک مسئول</span><select name="doctor_id" required>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected($encounter->doctor_id === $doctor->id)>{{ $doctor->name }}</option>
                        @endforeach
                    </select></label>
                    @if($encounter->type !== EncounterType::Outpatient)
                        <label class="field"><span>تخت</span><select name="bed_id" @required($encounter->type === EncounterType::Inpatient)>
                            @if($encounter->type !== EncounterType::Inpatient)<option value="">بدون تخت</option>@endif
                            @foreach($beds as $bed)<option value="{{ $bed->id }}" @selected($encounter->bed_id === $bed->id)>{{ $bed->code }}</option>@endforeach
                        </select></label>
                    @endif
                    <div><button class="button primary" type="submit">ذخیره تخصیص</button></div>
                </form>
            </section>
        @endif
    </div>
</x-layout>
