<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Bed;
use App\Models\Encounter;
use App\Models\MedicalOrder;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $type = $user->role->queue();
        $encounters = collect();
        $orders = collect();
        $wards = collect();
        $today = now(Format::TIMEZONE)->startOfDay()->utc();

        if ($type) {
            $queue = MedicalOrder::where('type', $type);
            $orders = (clone $queue)->pending()->with(['encounter.patient', 'encounter.ward', 'doctor'])
                ->orderByDesc('urgent')->oldest('created_at')->limit(6)->get();
            $stats = [
                'در صف اقدام' => (clone $queue)->pending()->count(),
                'سفارش فوری باز' => (clone $queue)->pending()->where('urgent', true)->count(),
                'تکمیل امروز' => (clone $queue)->where('completed_at', '>=', $today)->count(),
            ];
        } elseif ($user->role === Role::Admin) {
            $stats = [
                'کاربر فعال' => User::where('active', true)->count(),
                'کاربر غیرفعال' => User::where('active', false)->count(),
                'رخداد امروز' => DB::table('audit_events')->where('created_at', '>=', $today)->count(),
            ];
        } elseif ($user->role === Role::Manager) {
            $stats = [
                'مراجعه امروز' => Encounter::where('admitted_at', '>=', $today)->count(),
                'مراجعه باز' => Encounter::open()->count(),
                'تخت اشغال' => Bed::whereHas('currentEncounter')->count(),
            ];
        } else {
            $cases = Encounter::visibleTo($user);
            $encounters = (clone $cases)->open()->with(['patient', 'doctor', 'ward', 'bed'])->latest('id')->limit(6)->get();
            $stats = [
                'مراجعه باز' => (clone $cases)->open()->count(),
                'پذیرش امروز' => (clone $cases)->where('admitted_at', '>=', $today)->count(),
                'ترخیص امروز' => (clone $cases)->where('discharged_at', '>=', $today)->count(),
            ];
            if ($user->role === Role::Reception) {
                $stats['پرونده ثبت‌شده'] = Patient::count();
            }
        }

        if (in_array($user->role, [Role::Reception, Role::Manager], true)) {
            $wards = Ward::withCount([
                'beds as active_beds' => fn ($query) => $query->where('active', true),
                'beds as occupied_beds' => fn ($query) => $query->whereHas('currentEncounter'),
            ])->orderBy('code')->get();
        }

        $activeOrders = [];
        if (in_array($user->role, [Role::Doctor, Role::Nurse], true)) {
            $activeOrders = MedicalOrder::pending()
                ->whereHas('encounter', fn ($query) => $query->open()->visibleTo($user))
                ->selectRaw('type, COUNT(*) AS order_count')
                ->groupBy('type')->get()
                ->mapWithKeys(fn (MedicalOrder $order) => [$order->type->label() => $order->order_count])->all();
        }

        return view('dashboard', compact('stats', 'encounters', 'orders', 'wards', 'type', 'activeOrders'));
    }
}
