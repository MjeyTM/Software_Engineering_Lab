<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use App\Support\Audit;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->validate(['q' => 'nullable|string|max:160'])['q'] ?? '');
        $patients = Patient::query()->with('currentEncounter.ward');

        if (preg_match('/^HIS-(\d{1,12})$/i', $q, $matches)) {
            $patients->whereKey((int) $matches[1]);
        } elseif (preg_match('/^\d+$/D', $q)) {
            $patients->where('national_id', $q);
        } elseif ($q !== '') {
            $patients->whereRaw("name_key LIKE ? ESCAPE '!'", ['%'.strtr(Format::nameKey($q), ['!' => '!!', '%' => '!%', '_' => '!_']).'%']);
        }

        return view('patients.index', [
            'patients' => $patients->latest('id')->paginate(15)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create()
    {
        return view('patients.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'national_id' => 'required|digits:10',
            'birth_date' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today',
            'phone' => 'nullable|regex:/^\+?[0-9]{7,16}$/D',
            'accept_similar' => 'sometimes|accepted',
        ]);
        $nameKey = Format::nameKey($data['first_name'].' '.$data['last_name']);

        $patient = DB::transaction(function () use ($data, $nameKey, $request) {
            $duplicate = Patient::where('national_id', $data['national_id'])->first();
            if ($duplicate) {
                throw ValidationException::withMessages(['national_id' => 'این کد ملی قبلاً در پرونده '.$duplicate->recordNumber().' ثبت شده است.']);
            }

            $similar = Patient::where('name_key', $nameKey)->whereDate('birth_date', $data['birth_date'])->first();
            if ($similar && ! $request->boolean('accept_similar')) {
                throw ValidationException::withMessages(['similar' => 'پرونده '.$similar->recordNumber().' نام و تاریخ تولد یکسان دارد. ابتدا پرونده مشابه را بررسی کنید.']);
            }

            $patient = Patient::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'national_id' => $data['national_id'],
                'birth_date' => $data['birth_date'],
                'phone' => $data['phone'] ?? null,
                'name_key' => $nameKey,
            ]);
            Audit::record($request->user(), 'patient.created', 'patient', $patient->id, ['duplicate_acknowledged' => $similar !== null]);

            return $patient;
        });

        return redirect()->route('patients.show', $patient)->with('status', 'پرونده بیمار ثبت شد.');
    }

    public function show(Request $request, Patient $patient)
    {
        Audit::record($request->user(), 'patient.viewed', 'patient', $patient->id);

        return view('patients.show', [
            'patient' => $patient,
            'encounters' => $patient->encounters()->with(['ward', 'bed', 'doctor'])->latest('id')->get(),
            'open' => $patient->currentEncounter()->exists(),
            'wards' => Ward::orderBy('name')->get(),
            'doctors' => User::where('role', 'doctor')->where('active', true)->orderBy('name')->get(),
            'beds' => Bed::with('ward')->where('active', true)->whereDoesntHave('currentEncounter')->orderBy('code')->get(),
        ]);
    }
}
