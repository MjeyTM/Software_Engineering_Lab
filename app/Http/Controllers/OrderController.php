<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Models\Encounter;
use App\Models\MedicalOrder;
use App\Models\Service;
use App\Services\Workflow;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request, Encounter $encounter)
    {
        Gate::authorize('writeChart', $encounter);
        $data = $request->validate([
            'service_id' => 'required|integer',
            'quantity' => 'nullable|integer|min:1|max:1000',
            'urgent' => 'sometimes|accepted',
            'instructions' => 'nullable|string|max:3000',
        ]);

        DB::transaction(function () use ($data, $encounter, $request) {
            $encounter->refresh();
            Gate::authorize('writeChart', $encounter);
            Workflow::requireOpen($encounter);

            $service = Service::whereKey($data['service_id'])->where('active', true)
                ->where('type', '!=', ServiceType::Admission)->first();
            if (! $service) {
                throw ValidationException::withMessages(['service_id' => 'یک خدمت فعال را انتخاب کنید.']);
            }
            if ($service->type === ServiceType::Medication && (empty($data['quantity']) || empty($data['instructions']))) {
                throw ValidationException::withMessages(['instructions' => 'تعداد و متن دستور برای دارو الزامی است.']);
            }

            $order = $encounter->orders()->create([
                'service_id' => $service->id,
                'doctor_id' => $request->user()->id,
                'name' => $service->name,
                'type' => $service->type,
                'status' => OrderStatus::Open,
                'unit_price' => $service->price,
                'quantity' => $service->type === ServiceType::Medication ? $data['quantity'] : 1,
                'urgent' => $request->boolean('urgent'),
                'instructions' => $data['instructions'] ?? null,
            ]);
            Audit::record($request->user(), 'order.created', 'order', $order->id, ['type' => $order->type->value]);
        });

        return back()->with('status', 'دستور پزشک ثبت شد.');
    }

    public function cancel(Request $request, MedicalOrder $order)
    {
        Gate::authorize('writeChart', $order->encounter);
        $data = $request->validate(['reason' => 'required|string|max:1000']);

        DB::transaction(function () use ($data, $order, $request) {
            $order->refresh();
            Gate::authorize('writeChart', $order->encounter);
            Workflow::requirePending($order);
            $order->update(['status' => OrderStatus::Cancelled, 'cancellation_reason' => $data['reason']]);
            Audit::record($request->user(), 'order.cancelled', 'order', $order->id);
        });

        return back()->with('status', 'دستور لغو شد.');
    }

    public function queue(Request $request)
    {
        $type = $request->user()->role->queue();
        abort_unless($type, 403);
        $status = $request->validate(['status' => 'nullable|in:pending,completed,cancelled,all'])['status'] ?? 'pending';

        $orders = MedicalOrder::where('type', $type)->with(['encounter.patient', 'encounter.ward', 'doctor']);
        match ($status) {
            'pending' => $orders->pending(),
            'completed' => $orders->where('status', OrderStatus::Completed),
            'cancelled' => $orders->where('status', OrderStatus::Cancelled),
            default => null,
        };

        return view('orders.queue', [
            'orders' => $orders->orderByDesc('urgent')->orderBy('created_at')->orderBy('id')->paginate(15)->withQueryString(),
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function show(Request $request, MedicalOrder $order)
    {
        Gate::authorize('viewQueueItem', $order);
        $order->load(['encounter.patient', 'encounter.ward', 'doctor']);
        Audit::record($request->user(), 'order.viewed', 'order', $order->id);

        return view('orders.show', ['order' => $order]);
    }

    public function priority(Request $request, MedicalOrder $order)
    {
        Gate::authorize('viewQueueItem', $order);
        abort_unless($order->type === ServiceType::Lab, 403);
        $data = $request->validate(['urgent' => 'required|boolean']);

        DB::transaction(function () use ($data, $order, $request) {
            $order->refresh();
            Workflow::requirePending($order);
            $order->update(['urgent' => $data['urgent']]);
            Audit::record($request->user(), 'order.priority_changed', 'order', $order->id, ['urgent' => (bool) $data['urgent']]);
        });

        return back()->with('status', 'اولویت سفارش به‌روز شد.');
    }

    public function saveLab(Request $request, MedicalOrder $order)
    {
        Gate::authorize('viewQueueItem', $order);
        abort_unless($order->type === ServiceType::Lab, 403);
        if (is_string($request->input('sample_code'))) {
            $request->merge(['sample_code' => strtoupper($request->input('sample_code'))]);
        }
        $data = $request->validate([
            'sample_code' => ['required', 'string', 'max:24', 'regex:/^[A-Z0-9][A-Z0-9-]*$/D'],
            'result' => 'required|string|max:8000',
            'version' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($data, $order, $request) {
            $order->refresh();
            Workflow::requirePending($order);
            Workflow::checkVersion($order->result_version, $data['version']);
            if (MedicalOrder::where('sample_code', $data['sample_code'])->whereKeyNot($order->id)->exists()) {
                throw ValidationException::withMessages(['sample_code' => 'شناسه نمونه قبلاً برای سفارش دیگری ثبت شده است.']);
            }

            $order->update([
                'sample_code' => $data['sample_code'],
                'result' => $data['result'],
                'result_version' => $order->result_version + 1,
                'status' => OrderStatus::Draft,
            ]);
            Audit::record($request->user(), 'order.draft_saved', 'order', $order->id, ['version' => $order->result_version]);
        });

        return back()->with('status', 'پیش‌نویس آزمایش ذخیره شد.');
    }

    public function publish(Request $request, MedicalOrder $order)
    {
        Gate::authorize('publish', $order);
        $data = $request->validate(['version' => 'required|integer|min:0']);

        DB::transaction(function () use ($data, $order, $request) {
            $order->refresh();
            Workflow::requirePending($order);
            Workflow::checkVersion($order->result_version, $data['version']);
            if ($order->status !== OrderStatus::Draft || $order->sample_code === null || $order->result === null) {
                throw ValidationException::withMessages(['result' => 'ابتدا شناسه نمونه و پیش‌نویس نتیجه را ثبت کنید.']);
            }

            Workflow::complete($order, $request->user(), 'order.lab_published');
        });

        return back()->with('status', 'نتیجه نهایی در پرونده بیمار منتشر شد.');
    }

    public function reportImaging(Request $request, MedicalOrder $order)
    {
        Gate::authorize('viewQueueItem', $order);
        abort_unless($order->type === ServiceType::Imaging, 403);
        $data = $request->validate(['result' => 'required|string|max:8000']);

        DB::transaction(function () use ($data, $order, $request) {
            Workflow::complete($order->refresh(), $request->user(), 'order.imaging_reported', ['result' => $data['result']]);
        });

        return back()->with('status', 'گزارش تصویربرداری در پرونده ثبت شد.');
    }

    public function dispense(Request $request, MedicalOrder $order)
    {
        Gate::authorize('viewQueueItem', $order);
        abort_unless($order->type === ServiceType::Medication, 403);
        $request->validate(['quantity' => ['required', 'integer', Rule::in([$order->quantity])]]);

        DB::transaction(function () use ($order, $request) {
            Workflow::complete($order->refresh(), $request->user(), 'order.dispensed');
        });

        return back()->with('status', 'تحویل نسخه ثبت شد.');
    }
}
