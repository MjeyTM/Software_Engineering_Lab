@use('App\Support\Format')
<x-layout title="گزارش بخش‌ها">
    <x-page-heading title="گزارش بخش‌ها" subtitle="پذیرش و ترخیص در بازه انتخابی و وضعیت فعلی تخت‌ها">
        <x-slot:actions><a class="button primary" href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}">دریافت CSV</a></x-slot:actions>
    </x-page-heading>
    <div class="metrics">
        <x-metric label="پذیرش در بازه" :value="Format::number($wards->sum('admissions'))" icon="folder"/>
        <x-metric label="ترخیص در بازه" :value="Format::number($wards->sum('discharges'))" icon="activity"/>
        <x-metric label="تخت اشغال در حال حاضر" :value="Format::number($wards->sum('occupied_beds'))" icon="bed"/>
    </div>
    <section class="panel">
        <form class="filters" method="get" action="{{ route('reports.show') }}">
            <label class="field"><span>از تاریخ · میلادی</span><input type="date" name="from" dir="ltr" value="{{ $from }}" required></label>
            <label class="field"><span>تا تاریخ · میلادی</span><input type="date" name="to" dir="ltr" value="{{ $to }}" required></label>
            <button class="button primary" type="submit">نمایش گزارش</button>
        </form>
        <div class="table-scroll">
            <table aria-label="گزارش بخش‌ها">
                <thead><tr><th>بخش</th><th>پذیرش</th><th>ترخیص</th><th>تخت فعال</th><th>تخت اشغال</th><th>نرخ اشغال فعلی</th></tr></thead>
                <tbody>
                @foreach($wards as $ward)
                    <tr><td><strong>{{ $ward->name }}</strong><small class="muted"><bdi class="id-text">{{ $ward->code }}</bdi></small></td>
                        <td>{{ Format::number($ward->admissions) }}</td><td>{{ Format::number($ward->discharges) }}</td>
                        <td>{{ Format::number($ward->active_beds) }}</td><td>{{ Format::number($ward->occupied_beds) }}</td>
                        <td>{{ $ward->active_beds ? Format::number(round(100 * $ward->occupied_beds / $ward->active_beds)).'٪' : '—' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
