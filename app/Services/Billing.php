<?php

namespace App\Services;

use App\Models\Encounter;
use App\Models\MedicalOrder;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class Billing
{
    public static function chargeAdmission(Encounter $encounter): void
    {
        $service = Service::where('code', 'ADMISSION')->firstOrFail();
        self::charge($encounter->id, $service->name, 1, $service->price);
    }

    public static function chargeOrder(MedicalOrder $order): void
    {
        self::charge($order->encounter_id, $order->name, $order->quantity, $order->unit_price, $order->id);
    }

    public static function totals(Encounter $encounter): array
    {
        $total = (int) DB::table('charges')->where('encounter_id', $encounter->id)->sum(DB::raw('quantity * unit_price'));
        $paid = (int) DB::table('payments')->where('encounter_id', $encounter->id)->sum('amount');

        return ['total' => $total, 'paid' => $paid, 'balance' => $total - $paid];
    }

    private static function charge(int $encounterId, string $description, int $quantity, int $unitPrice, ?int $orderId = null): void
    {
        DB::table('charges')->insert([
            'encounter_id' => $encounterId,
            'medical_order_id' => $orderId,
            'description' => $description,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
