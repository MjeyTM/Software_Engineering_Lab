<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Bed;
use App\Models\Service;
use App\Models\User;
use App\Models\Ward;
use App\Services\Workflow;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function users()
    {
        return view('admin.users', [
            'users' => User::with('ward')->orderBy('name')->paginate(15),
            'wards' => Ward::orderBy('name')->get(),
        ]);
    }

    public function createUser(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $this->userData($request);
            $user = User::create($data);
            Audit::record($request->user(), 'admin.user_created', 'user', $user->id, $this->access($user));
        });

        return back()->with('status', 'کاربر ایجاد شد.');
    }

    public function updateUser(Request $request, User $user)
    {
        DB::transaction(function () use ($request, $user) {
            $user->refresh();
            $version = $request->validate(['version' => 'required|integer|min:0'])['version'];
            Workflow::checkVersion($user->version, $version);
            $data = $this->userData($request, $user);

            if ($user->id === $request->user()->id && ($data['role'] !== Role::Admin->value || ! $data['active'])) {
                throw ValidationException::withMessages(['role' => 'مدیر واردشده نمی‌تواند نقش مدیریتی یا دسترسی خودش را بردارد.']);
            }

            $before = $this->access($user);
            $user->update($data + ['version' => $user->version + 1]);
            Audit::record($request->user(), 'admin.user_updated', 'user', $user->id, [
                'before' => $before, 'after' => $this->access($user),
                'password_changed' => isset($data['password']),
            ]);
        });

        return back()->with('status', 'حساب کاربر به‌روز شد.');
    }

    public function catalog()
    {
        return view('admin.catalog', [
            'wards' => Ward::orderBy('name')->get(),
            'beds' => Bed::with(['ward', 'currentEncounter'])->orderBy('code')->paginate(15, pageName: 'beds'),
            'services' => Service::orderBy('type')->orderBy('name')->paginate(15, pageName: 'services'),
        ]);
    }

    public function createWard(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->validate([
                'code' => 'required|string|max:16|regex:/^[A-Z0-9-]+$/D|unique:wards,code',
                'name' => 'required|string|max:80',
            ]);
            $ward = Ward::create($data);
            Audit::record($request->user(), 'admin.ward_created', 'ward', $ward->id);
        });

        return back()->with('status', 'بخش ایجاد شد.');
    }

    public function createBed(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->validate([
                'code' => 'required|string|max:16|regex:/^[A-Z0-9-]+$/D|unique:beds,code',
                'ward_id' => 'required|integer|exists:wards,id',
            ]);
            $bed = Bed::create($data + ['active' => true]);
            Audit::record($request->user(), 'admin.bed_created', 'bed', $bed->id);
        });

        return back()->with('status', 'تخت ایجاد شد.');
    }

    public function updateBed(Request $request, Bed $bed)
    {
        $data = $request->validate(['active' => 'required|boolean']);

        DB::transaction(function () use ($request, $bed, $data) {
            $bed->refresh();
            if (! $data['active'] && $bed->currentEncounter()->exists()) {
                throw ValidationException::withMessages(['active' => 'تخت اشغال‌شده را نمی‌توان غیرفعال کرد.']);
            }

            $bed->update($data);
            Audit::record($request->user(), 'admin.bed_updated', 'bed', $bed->id, ['active' => $bed->active]);
        });

        return back()->with('status', 'وضعیت تخت به‌روز شد.');
    }

    public function createService(Request $request)
    {
        DB::transaction(function () use ($request) {
            $data = $request->validate([
                'code' => 'required|string|max:20|regex:/^[A-Z0-9-]+$/D|unique:services,code',
                'name' => 'required|string|max:100',
                'type' => 'required|in:lab,imaging,medication,care',
                'price' => 'required|integer|min:0|max:1000000000',
            ]);
            $service = Service::create($data + ['active' => true]);
            Audit::record($request->user(), 'admin.service_created', 'service', $service->id);
        });

        return back()->with('status', 'خدمت ایجاد شد.');
    }

    public function updateService(Request $request, Service $service)
    {
        $data = $request->validate([
            'price' => 'required|integer|min:0|max:1000000000',
            'active' => 'required|boolean',
            'version' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($request, $service, $data) {
            $service->refresh();
            Workflow::checkVersion($service->version, $data['version']);
            if ($service->type === ServiceType::Admission && ! $data['active']) {
                throw ValidationException::withMessages(['active' => 'خدمت پایه پذیرش باید فعال بماند.']);
            }

            $previous = ['price' => $service->price, 'active' => $service->active];
            $service->update(['price' => $data['price'], 'active' => $data['active'], 'version' => $service->version + 1]);
            Audit::record($request->user(), 'admin.service_updated', 'service', $service->id, [
                'before' => $previous, 'after' => ['price' => $service->price, 'active' => $service->active],
            ]);
        });

        return back()->with('status', 'تعرفه و وضعیت خدمت به‌روز شد.');
    }

    public function audit(Request $request)
    {
        $data = $request->validate([
            'action' => ['nullable', Rule::in(array_keys(Audit::LABELS))],
            'user_id' => 'nullable|integer|exists:users,id',
        ]);
        $query = DB::table('audit_events')->join('users', 'users.id', '=', 'audit_events.user_id')
            ->select('audit_events.*', 'users.name as actor', 'users.email');

        if (! empty($data['action'])) {
            $query->where('action', $data['action']);
        }
        if (! empty($data['user_id'])) {
            $query->where('user_id', $data['user_id']);
        }

        return view('admin.audit', [
            'events' => $query->latest('audit_events.id')->paginate(25)->withQueryString(),
            'actions' => Audit::LABELS,
            'users' => User::orderBy('name')->get(),
            'filters' => $data,
        ]);
    }

    private function userData(Request $request, ?User $user = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower($request->input('email'))]);
        }
        $emailRule = Rule::unique('users', 'email');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', $user ? $emailRule->ignore($user) : $emailRule],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:10', 'max:72'],
            'role' => ['required', Rule::enum(Role::class)],
            'active' => 'required|boolean',
            'can_publish_lab' => 'sometimes|boolean',
            'ward_id' => 'nullable|required_if:role,nurse|integer|exists:wards,id',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        } elseif (strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
            throw ValidationException::withMessages(['password' => 'گذرواژه حداکثر ۷۲ بایت است و نویسه تهی ندارد.']);
        }

        $data['ward_id'] = $data['role'] === Role::Nurse->value ? $data['ward_id'] : null;
        $data['can_publish_lab'] = $data['role'] === Role::Lab->value && $request->boolean('can_publish_lab');

        return $data;
    }

    private function access(User $user): array
    {
        return [
            'role' => $user->role->value,
            'active' => $user->active,
            'can_publish_lab' => $user->can_publish_lab,
            'ward_id' => $user->ward_id,
        ];
    }
}
