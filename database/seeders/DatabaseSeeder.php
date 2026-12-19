<?php

namespace Database\Seeders;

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
use App\Models\Ward;
use App\Services\Billing;
use App\Support\Format;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'his-demo-1405';

    public function run(): void
    {
        DB::transaction(function () {
            if (Ward::exists()) {
                return;
            }

            $general = Ward::create(['code' => 'GEN', 'name' => 'داخلی']);
            $emergency = Ward::create(['code' => 'ER', 'name' => 'اورژانس']);
            $clinic = Ward::create(['code' => 'OPD', 'name' => 'درمانگاه']);
            $beds = [];
            foreach ([[$general, 'A', 6], [$emergency, 'E', 4]] as [$ward, $prefix, $count]) {
                for ($i = 1; $i <= $count; $i++) {
                    $bed = $ward->beds()->create(['code' => sprintf('%s-%02d', $prefix, $i), 'active' => true]);
                    $beds[$bed->code] = $bed;
                }
            }

            $users = $this->staff($general);
            $services = $this->services();
            $first = $this->patient('نیلوفر', 'نمونه', '0000000101', '1993-07-14');
            $first->update(['allergies' => 'حساسیت دارویی ثبت‌شده در سناریوی آموزشی']);
            $second = $this->patient('آرمان', 'آزمایشی', '0000000102', '1987-05-04');
            $third = $this->patient('هستی', 'نمایشی', '0000000103', '2000-09-11');
            $fourth = $this->patient('پویا', 'تمرینی', '0000000104', '1990-02-20');
            $this->patient('مینا', 'آموزشی', '0000000105', '1980-04-04');

            $past = $this->encounter($first, $clinic, null, $users['doctor'], $users['reception'], EncounterType::Outpatient, 96);
            $past->update([
                'discharged_at' => now()->subHours(92),
                'discharged_by' => $users['doctor']->id,
                'summary' => 'پیگیری آموزشی ثبت و مراجعه بسته شد.',
            ]);
            $case = $this->encounter($first, $general, $beds['A-01'], $users['doctor'], $users['reception'], EncounterType::Inpatient, 2);
            $this->encounter($second, $general, $beds['A-02'], $users['doctor'], $users['reception'], EncounterType::Inpatient, 4);
            $this->encounter($third, $emergency, $beds['E-01'], $users['doctor-other'], $users['reception'], EncounterType::Emergency, 1);
            $this->encounter($fourth, $clinic, null, $users['doctor'], $users['reception'], EncounterType::Outpatient, 1);

            $this->order($case, $services['LAB-CBC'], [
                'status' => OrderStatus::Draft, 'sample_code' => 'SAMPLE-101', 'urgent' => true,
                'result' => 'نتیجه نمونه آموزشی جهت نمایش جریان تأیید.', 'result_version' => 1,
            ]);
            $this->order($case, $services['IMG-01'], ['instructions' => 'گزارش متنی سناریوی آموزشی']);
            $this->order($case, $services['MED-01'], ['quantity' => 2, 'instructions' => 'نمونه غیرواقعی برای نمایش تحویل نسخه']);
            $this->order($case, $services['MED-01'], [
                'status' => OrderStatus::Cancelled, 'cancellation_reason' => 'لغو در سناریوی آموزشی',
            ]);

            foreach ([[$past, 'diagnosis', 'تشخیص ثبت‌شده در سناریوی آموزشی'], [$case, 'note', 'یادداشت اولیه برای نمایش پرونده بالینی']] as [$encounter, $kind, $body]) {
                DB::table('clinical_entries')->insert([
                    'encounter_id' => $encounter->id, 'user_id' => $users['doctor']->id,
                    'kind' => $kind, 'body' => $body, 'created_at' => $encounter->admitted_at, 'updated_at' => $encounter->admitted_at,
                ]);
            }
        });
    }

    private function staff(Ward $ward): array
    {
        $password = Hash::make(self::PASSWORD);
        $users = [];
        foreach ([
            ['reception', 'علی مرادی', Role::Reception],
            ['doctor', 'دکتر سارا احمدی', Role::Doctor],
            ['doctor-other', 'دکتر ندا نمونه', Role::Doctor],
            ['nurse', 'الهام رضایی', Role::Nurse],
            ['lab', 'مریم کریمی', Role::Lab],
            ['reviewer', 'سارا شریفی', Role::Lab],
            ['imaging', 'ندا موسوی', Role::Imaging],
            ['pharmacy', 'رضا محمودی', Role::Pharmacy],
            ['finance', 'کیان حسینی', Role::Finance],
            ['manager', 'فرزانه انصاری', Role::Manager],
            ['admin', 'نگار حسینی', Role::Admin],
            ['inactive', 'حساب غیرفعال', Role::Reception],
        ] as [$account, $name, $role]) {
            $users[$account] = User::create([
                'name' => $name, 'email' => $account.'@his.test', 'role' => $role,
                'active' => $account !== 'inactive', 'can_publish_lab' => $account === 'reviewer',
                'ward_id' => $role === Role::Nurse ? $ward->id : null, 'password' => $password,
            ]);
        }

        return $users;
    }

    private function services(): array
    {
        $services = [];
        foreach ([
            ['ADMISSION', 'هزینه پذیرش', ServiceType::Admission, 250000],
            ['LAB-CBC', 'آزمایش خون (CBC)', ServiceType::Lab, 620000],
            ['LAB-02', 'آزمایش نمونه دوم', ServiceType::Lab, 420000],
            ['IMG-01', 'گزارش تصویربرداری', ServiceType::Imaging, 950000],
            ['MED-01', 'داروی نمونه A', ServiceType::Medication, 110000],
            ['CARE-01', 'اقدام مراقبتی', ServiceType::Care, 180000],
        ] as [$code, $name, $type, $price]) {
            $services[$code] = Service::create(compact('code', 'name', 'type', 'price') + ['active' => true]);
        }

        return $services;
    }

    private function patient(string $first, string $last, string $nationalId, string $birth): Patient
    {
        return Patient::create([
            'first_name' => $first, 'last_name' => $last, 'name_key' => Format::nameKey($first.' '.$last),
            'national_id' => $nationalId, 'birth_date' => $birth,
        ]);
    }

    private function encounter(Patient $patient, Ward $ward, ?Bed $bed, User $doctor, User $reception, EncounterType $type, int $hours): Encounter
    {
        $case = $patient->encounters()->create([
            'type' => $type, 'ward_id' => $ward->id, 'bed_id' => $bed?->id, 'doctor_id' => $doctor->id,
            'admitted_by' => $reception->id, 'admitted_at' => now()->subHours($hours),
        ]);
        Billing::chargeAdmission($case);

        return $case;
    }

    private function order(Encounter $case, Service $service, array $fields): MedicalOrder
    {
        return $case->orders()->create($fields + [
            'service_id' => $service->id, 'doctor_id' => $case->doctor_id,
            'type' => $service->type, 'name' => $service->name, 'status' => OrderStatus::Open,
            'unit_price' => $service->price,
        ]);
    }
}
