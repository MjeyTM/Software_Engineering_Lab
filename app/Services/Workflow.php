<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Encounter;
use App\Models\MedicalOrder;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

class Workflow
{
    public static function requireOpen(Encounter $encounter): void
    {
        if (! $encounter->isOpen()) {
            throw ValidationException::withMessages(['encounter' => 'این مراجعه بسته شده است.']);
        }
    }

    public static function requirePending(MedicalOrder $order): void
    {
        self::requireOpen($order->encounter);

        if (! $order->isPending()) {
            throw ValidationException::withMessages(['order' => 'این دستور تکمیل یا لغو شده است.']);
        }
    }

    // Call inside the transaction that checks the current order state.
    public static function complete(MedicalOrder $order, User $actor, string $event, array $fields = []): void
    {
        self::requirePending($order);
        $order->update($fields + [
            'status' => OrderStatus::Completed,
            'completed_by' => $actor->id,
            'completed_at' => now(),
        ]);
        Billing::chargeOrder($order);
        Audit::record($actor, $event, 'order', $order->id);
    }

    public static function checkVersion(int $current, mixed $submitted): void
    {
        if ($current !== (int) $submitted) {
            throw ValidationException::withMessages(['version' => 'اطلاعات پس از باز شدن فرم تغییر کرده است. آخرین نسخه را بررسی و دوباره ثبت کنید.']);
        }
    }
}
