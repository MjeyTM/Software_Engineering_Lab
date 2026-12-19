@use('App\Enums\ServiceType')
@use('App\Support\Format')
<x-layout title="داده‌های پایه">
    <x-page-heading title="داده‌های پایه" subtitle="مدیریت بخش، تخت و تعرفه خدمات"/>
    <div class="columns">
        <div class="stack">
            <section class="panel">
                <div class="panel-head"><h2>تعرفه خدمات</h2></div>
                <div class="panel-body stack">
                    @foreach($services as $service)
                        <details class="fold">
                            <summary>{{ $service->name }} <bdi class="id-text muted">{{ $service->code }}</bdi> · {{ Format::money($service->price) }}
                                <span class="badge {{ $service->active ? 'green' : 'neutral' }}">{{ $service->active ? 'فعال' : 'غیرفعال' }}</span></summary>
                            <form class="stack" action="{{ route('admin.services.update', $service) }}" method="post">
                                @csrf
                                @method('PATCH')
                                <input name="version" type="hidden" value="{{ $service->version }}">
                                <label class="field"><span>تعرفه · ریال</span><input name="price" type="number" min="0" max="1000000000" required value="{{ $service->price }}"></label>
                                <label class="field"><span>وضعیت</span><select name="active">
                                    <option value="1" @selected($service->active)>فعال</option>
                                    @unless($service->type === ServiceType::Admission)<option value="0" @selected(!$service->active)>غیرفعال</option>@endunless
                                </select></label>
                                <div><button class="button sm" type="submit">ذخیره تعرفه</button></div>
                            </form>
                        </details>
                    @endforeach
                </div>
                {{ $services->withQueryString()->links() }}
            </section>
            <section class="panel">
                <div class="panel-head"><h2>تخت‌های بخش‌ها</h2></div>
                <div class="table-scroll">
                    <table aria-label="تخت‌ها">
                        <thead><tr><th>تخت</th><th>بخش</th><th>وضعیت</th><th><span class="sr-only">عملیات</span></th></tr></thead>
                        <tbody>
                        @foreach($beds as $bed)
                            <tr>
                                <td><bdi class="id-text">{{ $bed->code }}</bdi></td><td>{{ $bed->ward->name }}</td>
                                <td><span class="badge {{ $bed->currentEncounter ? 'amber' : ($bed->active ? 'green' : 'neutral') }}">
                                    {{ $bed->currentEncounter ? 'اشغال' : ($bed->active ? 'آزاد' : 'غیرفعال') }}</span></td>
                                <td class="actions-cell">
                                    @unless($bed->currentEncounter)
                                        <form method="post" action="{{ route('admin.beds.update', $bed) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input name="active" type="hidden" value="{{ $bed->active ? 0 : 1 }}">
                                            <button class="button outline sm" type="submit">{{ $bed->active ? 'غیرفعال کردن' : 'فعال کردن' }}</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $beds->withQueryString()->links() }}
            </section>
        </div>
        <aside class="stack">
            <section class="panel">
                <div class="panel-head"><h2>بخش‌ها</h2></div>
                <div class="panel-body stack">
                    <div>
                        @foreach($wards as $ward)<div class="list-row"><strong>{{ $ward->name }}</strong><bdi class="id-text muted">{{ $ward->code }}</bdi></div>@endforeach
                    </div>
                    <form class="stack" action="{{ route('admin.wards.store') }}" method="post">
                        @csrf
                        <div class="field-grid">
                            <label class="field"><span>نام بخش</span><input name="name" required maxlength="80"></label>
                            <label class="field"><span>کد بخش</span><input name="code" dir="ltr" required maxlength="16" placeholder="WARD-01"></label>
                        </div>
                        <div><button class="button" type="submit">افزودن بخش</button></div>
                    </form>
                </div>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>تخت جدید</h2></div>
                <form class="panel-body stack" action="{{ route('admin.beds.store') }}" method="post">
                    @csrf
                    <label class="field"><span>بخش</span><select name="ward_id" required>
                        @foreach($wards as $ward)<option value="{{ $ward->id }}">{{ $ward->name }}</option>@endforeach
                    </select></label>
                    <label class="field"><span>کد تخت</span><input name="code" dir="ltr" required maxlength="16" placeholder="A-07"></label>
                    <div><button class="button" type="submit">افزودن تخت</button></div>
                </form>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>خدمت جدید</h2></div>
                <form class="panel-body stack" action="{{ route('admin.services.store') }}" method="post">
                    @csrf
                    <div class="field-grid">
                        <label class="field"><span>نام خدمت</span><input name="name" required maxlength="100"></label>
                        <label class="field"><span>کد خدمت</span><input name="code" dir="ltr" required maxlength="20" placeholder="LAB-03"></label>
                        <label class="field"><span>نوع خدمت</span><select name="type">
                            @foreach(ServiceType::cases() as $type)
                                @unless($type === ServiceType::Admission)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endunless
                            @endforeach
                        </select></label>
                        <label class="field"><span>تعرفه · ریال</span><input name="price" type="number" dir="ltr" min="0" max="1000000000" required></label>
                    </div>
                    <div><button class="button" type="submit">افزودن خدمت</button></div>
                </form>
            </section>
        </aside>
    </div>
</x-layout>
