<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use App\Services\Billing;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public const METHODS = ['card' => 'کارت', 'cash' => 'نقدی', 'transfer' => 'حواله'];

    public function show(Request $request, Encounter $encounter)
    {
        Gate::authorize('invoice', $encounter);
        $encounter->load(['patient', 'ward']);
        $data = DB::transaction(function () use ($request, $encounter) {
            Audit::record($request->user(), 'invoice.viewed', 'encounter', $encounter->id);

            return [
                'encounter' => $encounter,
                'charges' => DB::table('charges')->where('encounter_id', $encounter->id)->oldest('id')->get(),
                'payments' => DB::table('payments')->where('encounter_id', $encounter->id)->latest('id')->get(),
                'totals' => Billing::totals($encounter),
                'reference' => (string) Str::uuid(),
                'methods' => self::METHODS,
            ];
        });

        return view('billing.show', $data);
    }

    public function pay(Request $request, Encounter $encounter)
    {
        Gate::authorize('invoice', $encounter);
        $data = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000000000',
            'method' => 'required|in:card,cash,transfer',
            'reference' => 'required|uuid',
        ]);

        DB::transaction(function () use ($data, $encounter, $request) {
            $receipt = DB::table('payments')->where('reference', $data['reference'])->first();
            if ($receipt) {
                if ($receipt->encounter_id === $encounter->id && $receipt->amount === (int) $data['amount'] && $receipt->method === $data['method']) {
                    return;
                }

                throw ValidationException::withMessages(['reference' => 'این شناسه پرداخت قبلاً مصرف شده است. صفحه را تازه‌سازی کنید.']);
            }

            if ($data['amount'] > Billing::totals($encounter)['balance']) {
                throw ValidationException::withMessages(['amount' => 'مبلغ پرداخت نمی‌تواند از مانده صورتحساب بیشتر باشد.']);
            }

            $id = DB::table('payments')->insertGetId($data + [
                'encounter_id' => $encounter->id,
                'user_id' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Audit::record($request->user(), 'invoice.payment_added', 'encounter', $encounter->id, ['payment_id' => $id]);
        });

        return redirect()->route('billing.show', $encounter)->with('status', 'پرداخت ثبت شد.');
    }
}
