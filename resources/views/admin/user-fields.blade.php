@use('App\Enums\Role')
<div class="field-grid">
    <label class="field"><span>نام کارکنان</span><input name="name" value="{{ $account?->name }}" maxlength="100" required></label>
    <label class="field"><span>ایمیل</span><input name="email" type="email" dir="ltr" value="{{ $account?->email }}" required></label>
    <label class="field"><span>نقش</span><select name="role">
        @foreach(Role::cases() as $role)<option value="{{ $role->value }}" @selected($account?->role === $role)>{{ $role->label() }}</option>@endforeach
    </select></label>
    <label class="field"><span>بخش · الزامی برای پرستار</span><select name="ward_id">
        <option value="">انتخاب بخش</option>
        @foreach($wards as $ward)<option value="{{ $ward->id }}" @selected($account?->ward_id === $ward->id)>{{ $ward->name }}</option>@endforeach
    </select></label>
    <label class="field wide"><span>{{ $account ? 'گذرواژه جدید · اختیاری' : 'گذرواژه · حداقل ۱۰ نویسه' }}</span>
        <input type="password" name="password" dir="ltr" autocomplete="new-password" minlength="10" maxlength="72" @required(!$account)>
    </label>
</div>
<div class="cluster">
    <input type="hidden" name="active" value="0">
    <label class="check"><input type="checkbox" name="active" value="1" @checked($account?->active ?? true)> حساب فعال</label>
    <input type="hidden" name="can_publish_lab" value="0">
    <label class="check"><input type="checkbox" name="can_publish_lab" value="1" @checked($account?->can_publish_lab)> مجوز انتشار آزمایش</label>
</div>
