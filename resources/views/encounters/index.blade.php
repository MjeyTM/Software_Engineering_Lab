<x-layout title="مراجعه‌ها">
    <x-page-heading title="مراجعه‌ها" subtitle="مراجعه‌های قابل دسترسی برای نقش شما"/>
    <section class="panel">
        <form class="filters" action="{{ route('encounters.index') }}" method="get">
            <label class="field grow"><span>نام بیمار یا شماره پرونده</span><input name="q" value="{{ $q }}" placeholder="نام یا HIS-000001"></label>
            <label class="field"><span>وضعیت</span><select name="status">
                <option value="open" @selected($status === 'open')>باز</option>
                <option value="closed" @selected($status === 'closed')>ترخیص‌شده</option>
                <option value="all" @selected($status === 'all')>همه</option>
            </select></label>
            <button class="button primary" type="submit"><x-icon name="search"/> اعمال فیلتر</button>
        </form>
        <x-encounter-table :encounters="$encounters"/>
        {{ $encounters->links() }}
    </section>
</x-layout>
