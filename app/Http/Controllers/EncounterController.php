<?php

namespace App\Http\Controllers;

use App\Enums\EncounterType;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Bed;
use App\Models\Encounter;
use App\Models\MedicalOrder;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing;
use App\Services\Workflow;
use App\Support\Audit;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EncounterController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Encounter::class);
        $data = $request->validate(['status' => 'nullable|in:open,closed,all', 'q' => 'nullable|string|max:160']);
        $status = $data['status'] ?? 'open';
        $q = trim($data['q'] ?? '');
        $encounters = Encounter::visibleTo($request->user())->with(['patient', 'doctor', 'ward', 'bed']);

        match ($status) {
            'open' => $encounters->open(),
            'closed' => $encounters->whereNotNull('discharged_at'),
            default => null,
        };

        if ($q !== '') {
            $encounters->whereHas('patient', function ($patient) use ($q) {
                if (preg_match('/^HIS-(\d{1,12})$/i', $q, $matches)) {
                    $patient->whereKey((int) $matches[1]);
                } else {
                    $patient->whereRaw("name_key LIKE ? ESCAPE '!'", ['%'.strtr(Format::nameKey($q), ['!' => '!!', '%' => '!%', '_' => '!_']).'%']);
                }
            });
        }

        return view('encounters.index', [
            'encounters' => $encounters->latest('admitted_at')->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(EncounterType::class)],
            'ward_id' => 'required|integer|exists:wards,id',
            'doctor_id' => 'required|integer',
            'bed_id' => 'nullable|integer',
        ]);
        $type = EncounterType::from($data['type']);

        $encounter = DB::transaction(function () use ($request, $data, $type, $patient) {
            if ($patient->currentEncounter()->exists()) {
                throw ValidationException::withMessages(['patient' => 'بیمار یک مراجعه باز دارد.']);
            }

            $this->checkDoctor((int) $data['doctor_id']);
            $bed = $this->selectBed($type, (int) $data['ward_id'], $data['bed_id'] ?? null);
            $encounter = $patient->encounters()->create([
                'type' => $type,
                'ward_id' => $data['ward_id'],
                'bed_id' => $bed?->id,
                'doctor_id' => $data['doctor_id'],
                'admitted_by' => $request->user()->id,
                'admitted_at' => now(),
            ]);
            Billing::chargeAdmission($encounter);
            Audit::record($request->user(), 'encounter.opened', 'encounter', $encounter->id, ['bed_id' => $bed?->id]);

            return $encounter;
        });

        return redirect()->route('encounters.show', $encounter)->with('status', 'مراجعه ثبت شد.');
    }

    public function assignment(Request $request, Encounter $encounter)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'bed_id' => 'nullable|integer',
            'version' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Workflow::requireOpen($encounter);
            Workflow::checkVersion($encounter->assignment_version, $data['version']);
            $this->checkDoctor((int) $data['doctor_id']);
            $bed = $this->selectBed($encounter->type, $encounter->ward_id, $data['bed_id'] ?? null, $encounter->id);
            $before = ['doctor' => $encounter->doctor_id, 'bed' => $encounter->bed_id];
            $encounter->update([
                'doctor_id' => $data['doctor_id'],
                'bed_id' => $bed?->id,
                'assignment_version' => $encounter->assignment_version + 1,
            ]);
            Audit::record($request->user(), 'encounter.assignment_changed', 'encounter', $encounter->id, [
                'before' => $before, 'after' => ['doctor' => (int) $data['doctor_id'], 'bed' => $bed?->id],
            ]);
        });

        return back()->with('status', 'تخصیص مراجعه به‌روز شد.');
    }

    public function show(Request $request, Encounter $encounter)
    {
        Gate::authorize('view', $encounter);
        $encounter->load(['patient', 'doctor', 'ward', 'bed']);
        $user = $request->user();

        if (Gate::allows('viewChart', $encounter)) {
            Audit::record($user, 'chart.viewed', 'encounter', $encounter->id);

            return view('encounters.chart', $this->chartData($encounter, $user));
        }

        return view('encounters.show', [
            'encounter' => $encounter,
            'doctors' => $user->role === Role::Reception ? User::where('role', Role::Doctor)->where('active', true)->orderBy('name')->get() : collect(),
            'beds' => $user->role === Role::Reception
                ? Bed::where('ward_id', $encounter->ward_id)->where('active', true)->whereDoesntHave('currentEncounter', fn ($query) => $query->whereKeyNot($encounter->id))->orderBy('code')->get()
                : collect(),
        ]);
    }

    public function discharge(Request $request, Encounter $encounter)
    {
        Gate::authorize('writeChart', $encounter);
        $data = $request->validate(['summary' => 'required|string|min:8|max:5000']);

        DB::transaction(function () use ($request, $encounter, $data) {
            $encounter->refresh();
            Gate::authorize('writeChart', $encounter);
            Workflow::requireOpen($encounter);
            if ($encounter->orders()->pending()->exists()) {
                throw ValidationException::withMessages(['summary' => 'ابتدا تمام دستورهای باز را تکمیل یا لغو کنید.']);
            }

            $encounter->update([
                'summary' => $data['summary'],
                'discharged_at' => now(),
                'discharged_by' => $request->user()->id,
            ]);
            Audit::record($request->user(), 'encounter.discharged', 'encounter', $encounter->id, ['released_bed_id' => $encounter->bed_id]);
        });

        return redirect()->route('encounters.discharge-document', $encounter)->with('status', 'ترخیص ثبت شد.');
    }

    public function dischargeDocument(Request $request, Encounter $encounter)
    {
        Gate::authorize('viewChart', $encounter);
        abort_if($encounter->isOpen(), 404);
        $encounter->load(['patient', 'doctor', 'ward']);
        Audit::record($request->user(), 'discharge.viewed', 'encounter', $encounter->id);

        return view('encounters.discharge', ['encounter' => $encounter]);
    }

    private function checkDoctor(int $doctorId): void
    {
        if (! User::whereKey($doctorId)->where('role', Role::Doctor)->where('active', true)->exists()) {
            throw ValidationException::withMessages(['doctor_id' => 'یک پزشک فعال را انتخاب کنید.']);
        }
    }

    private function selectBed(EncounterType $type, int $wardId, mixed $bedId, ?int $encounterId = null): ?Bed
    {
        if ($bedId === null && $type !== EncounterType::Inpatient) {
            return null;
        }
        if ($bedId === null || $type === EncounterType::Outpatient) {
            throw ValidationException::withMessages(['bed_id' => 'تخت برای بستری الزامی است و به مراجعه سرپایی تخصیص نمی‌یابد.']);
        }

        $bed = Bed::whereKey($bedId)->where('ward_id', $wardId)->where('active', true)->first();
        $occupant = $bed?->currentEncounter()->first();
        if (! $bed || ($occupant && $occupant->id !== $encounterId)) {
            throw ValidationException::withMessages(['bed_id' => 'این تخت در بخش انتخابی آزاد نیست.']);
        }

        return $bed;
    }

    private function chartData(Encounter $encounter, User $user): array
    {
        $history = $user->role === Role::Doctor
            ? $encounter->patient->encounters()->whereKeyNot($encounter->id)->whereNotNull('discharged_at')->select('id')
            : Encounter::whereKey($encounter->id)->whereRaw('1 = 0')->select('id');

        return [
            'encounter' => $encounter,
            'orders' => $encounter->orders()->with('doctor')->latest('id')->get(),
            'clinicalEntries' => $this->chartEntries('clinical_entries', $encounter->id),
            'vitals' => $this->chartEntries('vitals', $encounter->id),
            'nursingActions' => $this->chartEntries('nursing_actions', $encounter->id),
            'previousEntries' => DB::table('clinical_entries')->whereIn('encounter_id', $history)->latest()->limit(25)->get(),
            'previousResults' => MedicalOrder::whereIn('encounter_id', $history)
                ->where('status', OrderStatus::Completed)->whereIn('type', [ServiceType::Lab, ServiceType::Imaging])
                ->latest('completed_at')->limit(25)->get(),
            'services' => $user->role === Role::Doctor
                ? Service::where('type', '!=', ServiceType::Admission)->where('active', true)->orderBy('type')->orderBy('name')->get()
                : collect(),
        ];
    }

    private function chartEntries(string $table, int $encounterId)
    {
        return DB::table($table)->join('users', 'users.id', '=', $table.'.user_id')
            ->where($table.'.encounter_id', $encounterId)
            ->select($table.'.*', 'users.name as author_name')
            ->latest($table.'.id')->get();
    }
}
