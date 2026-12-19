@use('App\Support\Format')
<x-layout title="پرونده بیماران">
    <x-page-heading title="پرونده بیماران" subtitle="جست‌وجو با کد ملی، شماره پرونده یا نام بیمار">
        <x-slot:actions><a class="button primary" href="{{ route('patients.create') }}"><x-icon name="add"/> ثبت بیمار جدید</a></x-slot:actions>
    </x-page-heading>
    <section class="panel">
        <form class="filters" action="{{ route('patients.index') }}" method="get">
            <label class="field grow"><span>جست‌وجوی بیمار</span><input name="q" value="{{ $q }}" placeholder="مثلاً HIS-000001"></label>
            <button class="button primary" type="submit"><x-icon name="search"/> جست‌وجو</button>
            @if($q !== '')<a class="button outline" href="{{ route('patients.index') }}">پاک کردن جست‌وجو</a>@endif
        </form>
        <div class="table-scroll">
            <table aria-label="پرونده بیماران">
                <thead><tr><th>نام بیمار</th><th>شماره پرونده</th><th>کد ملی</th><th>تاریخ تولد</th><th>مراجعه باز</th><th><span class="sr-only">عملیات</span></th></tr></thead>
                <tbody>
                @forelse($patients as $patient)
                    <tr>
                        <td><strong>{{ $patient->fullName() }}</strong></td>
                        <td><bdi class="id-text">{{ $patient->recordNumber() }}</bdi></td>
                        <td><bdi class="id-text">{{ $patient->national_id }}</bdi></td>
                        <td class="numeric">{{ Format::number($patient->birth_date->format('Y/m/d')) }}</td>
                        <td>@if($patient->currentEncounter)<span class="badge green">{{ $patient->currentEncounter->ward->name }}</span>@else<span class="muted">—</span>@endif</td>
                        <td class="actions-cell"><a class="inline-link" href="{{ route('patients.show', $patient) }}">مشاهده پرونده</a></td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">پرونده‌ای پیدا نشد. شناسه را بررسی کنید یا بیمار جدید ثبت کنید.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $patients->links() }}
    </section>
</x-layout>
