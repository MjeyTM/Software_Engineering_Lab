<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Models\Encounter;
use App\Services\Workflow;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChartController extends Controller
{
    public function allergies(Request $request, Encounter $encounter)
    {
        Gate::authorize('writeChart', $encounter);
        $data = $request->validate(['allergies' => 'nullable|string|max:2000', 'version' => 'required|integer|min:0']);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Gate::authorize('writeChart', $encounter);
            Workflow::requireOpen($encounter);
            $patient = $encounter->patient;
            Workflow::checkVersion($patient->allergy_version, $data['version']);
            $patient->update(['allergies' => $data['allergies'] ?? null, 'allergy_version' => $patient->allergy_version + 1]);
            Audit::record($request->user(), 'chart.allergies_updated', 'patient', $patient->id);
        });

        return back()->with('status', 'حساسیت‌های پرونده به‌روز شد.');
    }

    public function note(Request $request, Encounter $encounter)
    {
        Gate::authorize('writeChart', $encounter);
        $data = $request->validate(['kind' => 'required|in:diagnosis,note', 'body' => 'required|string|max:5000']);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Gate::authorize('writeChart', $encounter);
            Workflow::requireOpen($encounter);
            $this->record('clinical_entries', $data, $encounter, $request, 'chart.entry_added');
        });

        return back()->with('status', 'یادداشت بالینی ثبت شد.');
    }

    public function vital(Request $request, Encounter $encounter)
    {
        Gate::authorize('nurse', $encounter);
        $data = $request->validate([
            'systolic' => 'required|integer|min:0|max:999',
            'diastolic' => 'required|integer|min:0|lte:systolic',
            'pulse' => 'required|integer|min:0|max:999',
            'temperature' => 'required|numeric|min:0|max:99|decimal:0,1',
            'oxygen' => 'required|integer|min:0|max:100',
        ]);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Gate::authorize('nurse', $encounter);
            Workflow::requireOpen($encounter);
            $this->record('vitals', $data, $encounter, $request, 'chart.vitals_added');
        });

        return back()->with('status', 'علائم حیاتی ثبت شد.');
    }

    public function nursingAction(Request $request, Encounter $encounter)
    {
        Gate::authorize('nurse', $encounter);
        $data = $request->validate([
            'medical_order_id' => 'nullable|integer',
            'performed' => 'required|boolean',
            'details' => 'required|string|max:2000',
        ]);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Gate::authorize('nurse', $encounter);
            Workflow::requireOpen($encounter);

            if (! empty($data['medical_order_id'])) {
                $order = $encounter->orders()->whereKey($data['medical_order_id'])->first();
                if (! $order || $order->status === OrderStatus::Cancelled) {
                    throw ValidationException::withMessages(['medical_order_id' => 'دستور انتخاب‌شده برای این مراجعه فعال نیست.']);
                }
                if ($data['performed'] && $order->type === ServiceType::Medication && $order->status !== OrderStatus::Completed) {
                    throw ValidationException::withMessages(['medical_order_id' => 'تحویل این نسخه هنوز در داروخانه ثبت نشده است.']);
                }
                if ($data['performed'] && $order->type === ServiceType::Care) {
                    Workflow::complete($order, $request->user(), 'order.care_completed');
                }
            }

            $this->record('nursing_actions', $data, $encounter, $request, 'chart.nursing_action_added');
        });

        return back()->with('status', 'اقدام پرستاری ثبت شد.');
    }

    private function record(string $table, array $data, Encounter $encounter, Request $request, string $event): void
    {
        $id = DB::table($table)->insertGetId($data + [
            'encounter_id' => $encounter->id,
            'user_id' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::record($request->user(), $event, 'encounter', $encounter->id, ['entry_id' => $id]);
    }
}
