<x-layout title="ثبت بیمار جدید">
    <x-page-heading title="ثبت بیمار جدید" subtitle="نام، نام خانوادگی، کد ملی و تاریخ تولد الزامی‌اند."
        :back="route('patients.index')" back-label="پرونده بیماران"/>
    <section class="panel panel-highlight form-panel">
        <div class="panel-head"><h2>اطلاعات هویتی</h2></div>
        <form method="post" action="{{ route('patients.store') }}" class="panel-body stack">
            @csrf
            <div class="field-grid">
                <label class="field"><span>نام</span><input name="first_name" value="{{ old('first_name') }}" required maxlength="80"></label>
                <label class="field"><span>نام خانوادگی</span><input name="last_name" value="{{ old('last_name') }}" required maxlength="80"></label>
                <label class="field"><span>کد ملی</span><input name="national_id" dir="ltr" inputmode="numeric" value="{{ old('national_id') }}" required maxlength="10" placeholder="۱۰ رقم"></label>
                <label class="field"><span>تاریخ تولد · میلادی</span><input name="birth_date" type="date" dir="ltr" value="{{ old('birth_date') }}" required></label>
                <label class="field"><span>شماره تماس · اختیاری</span><input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" maxlength="18"></label>
            </div>
            @if($errors->has('similar'))
                <label class="check"><input type="checkbox" name="accept_similar" value="1"> پرونده مشابه را بررسی کردم و ثبت پرونده مجزا را تأیید می‌کنم.</label>
            @endif
            <div class="form-actions"><button class="button primary" type="submit">ذخیره پرونده</button><a class="button outline" href="{{ route('patients.index') }}">انصراف</a></div>
        </form>
    </section>
</x-layout>
