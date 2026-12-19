<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Models\Bed;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HospitalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_reception_can_find_a_patient_by_either_identifier_and_cannot_duplicate_national_id(): void
    {
        $this->actingAs($this->staff('reception'));
        foreach (['۰۰۰۰۰۰۰۱۰۱', 'HIS-000001'] as $identifier) {
            $this->get(route('patients.index', ['q' => $identifier]))
                ->assertOk()->assertSee('نیلوفر نمونه')->assertDontSee('آرمان آزمایشی');
        }

        $data = ['first_name' => 'نیلوفر', 'last_name' => 'نمونه', 'national_id' => '0000000101', 'birth_date' => '1993-07-14'];
        $this->post(route('patients.store'), $data)->assertSessionHasErrors('national_id');
        $data['national_id'] = '0000000801';
        $this->post(route('patients.store'), $data)->assertSessionHasErrors('similar');
        $this->post(route('patients.store'), $data + ['accept_similar' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('patients', ['national_id' => '0000000801']);
    }

    public function test_admission_checks_bed_availability_and_creates_one_charge(): void
    {
        $this->actingAs($this->staff('reception'));
        $patient = Patient::where('national_id', '0000000105')->firstOrFail();
        $taken = Bed::where('code', 'A-01')->firstOrFail();
        $data = ['type' => 'inpatient', 'ward_id' => $taken->ward_id, 'bed_id' => $taken->id, 'doctor_id' => $this->staff('doctor')->id];

        $this->post(route('encounters.store', $patient), $data)->assertSessionHasErrors('bed_id');
        $this->assertFalse($patient->currentEncounter()->exists());

        $data['bed_id'] = Bed::where('code', 'A-03')->value('id');
        $this->post(route('encounters.store', $patient), $data)->assertSessionHasNoErrors();
        $case = $patient->currentEncounter()->firstOrFail();
        $this->assertSame(250000, Billing::totals($case)['balance']);
        $this->post(route('encounters.store', $patient), $data)->assertSessionHasErrors('patient');
        $this->assertSame(1, DB::table('charges')->where('encounter_id', $case->id)->count());
    }

    public function test_database_rejects_a_second_open_encounter_on_the_same_bed(): void
    {
        $case = $this->mainCase();
        $copy = $case->getAttributes();
        unset($copy['id']);
        $copy['patient_id'] = Patient::where('national_id', '0000000105')->value('id');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('UNIQUE constraint failed: encounters.bed_id');
        DB::table('encounters')->insert($copy);
    }

    public function test_doctor_and_nurse_are_scoped_to_their_assignments_and_reception_cannot_read_clinical_content(): void
    {
        $case = $this->mainCase();
        $this->actingAs($this->staff('reception'))->get(route('encounters.show', $case))
            ->assertOk()->assertDontSee('یادداشت اولیه برای نمایش پرونده بالینی');
        $this->actingAs($this->staff('doctor-other'))->get(route('encounters.show', $case))->assertForbidden();
        $this->actingAs($this->staff('doctor-other'))->post(route('orders.store', $case), [])->assertForbidden();

        $otherWard = Encounter::open()->where('doctor_id', $this->staff('doctor-other')->id)->firstOrFail();
        $this->actingAs($this->staff('nurse'))->get(route('encounters.show', $otherWard))->assertForbidden();
        $this->actingAs($this->staff('doctor'))->get(route('encounters.show', $case))
            ->assertOk()->assertSee('تشخیص ثبت‌شده در سناریوی آموزشی');
        $this->assertDatabaseHas('audit_events', ['action' => 'chart.viewed', 'subject_id' => $case->id]);
    }

    public function test_order_draft_is_private_until_a_permitted_reviewer_publishes_the_current_version(): void
    {
        $case = $this->mainCase();
        $service = Service::where('code', 'LAB-02')->firstOrFail();
        $this->actingAs($this->staff('doctor'))->post(route('orders.store', $case), ['service_id' => $service->id])->assertSessionHasNoErrors();
        $order = $case->orders()->where('service_id', $service->id)->firstOrFail();
        $this->assertSame($this->staff('doctor')->id, $order->doctor_id);
        $this->assertNotNull($order->created_at);

        $this->actingAs($this->staff('lab'))->get(route('orders.queue'))->assertOk()->assertSee($order->orderNumber());
        $draft = ['sample_code' => 'VERIFY-102', 'result' => 'متن نتیجه محرمانه نمونه', 'version' => 0];
        $this->post(route('orders.draft', $order), $draft)->assertSessionHasNoErrors();
        $this->post(route('orders.publish', $order), ['version' => 1])->assertForbidden();
        $this->actingAs($this->staff('doctor'))->get(route('encounters.show', $case))
            ->assertOk()->assertDontSee($draft['result']);

        $this->actingAs($this->staff('reviewer'))->post(route('orders.publish', $order), ['version' => 0])
            ->assertSessionHasErrors('version');
        $this->post(route('orders.publish', $order), ['version' => 1])->assertSessionHasNoErrors();
        $this->post(route('orders.publish', $order), ['version' => 1])->assertSessionHasErrors('order');
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame(1, DB::table('charges')->where('medical_order_id', $order->id)->count());
        $this->actingAs($this->staff('doctor'))->get(route('encounters.show', $case))
            ->assertOk()->assertSee($draft['result']);
    }

    public function test_nursing_imaging_and_dispensing_record_their_own_actions(): void
    {
        $case = $this->mainCase();
        $this->actingAs($this->staff('nurse'))->post(route('chart.vital', $case), [
            'systolic' => 115, 'diastolic' => 76, 'pulse' => 72, 'temperature' => '36.7', 'oxygen' => 98,
        ])->assertSessionHasNoErrors();
        $this->post(route('chart.nursing', $case), ['performed' => 0, 'details' => 'اقدام نمونه انجام نشد.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('nursing_actions', ['encounter_id' => $case->id, 'performed' => 0]);

        $image = $case->orders()->where('type', ServiceType::Imaging)->firstOrFail();
        $this->actingAs($this->staff('imaging'))->post(route('orders.report', $image), ['result' => 'گزارش متنی آموزشی'])
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Completed, $image->fresh()->status);

        $drug = $case->orders()->where('type', ServiceType::Medication)->pending()->firstOrFail();
        $cancelled = $case->orders()->where('status', OrderStatus::Cancelled)->firstOrFail();
        $this->actingAs($this->staff('pharmacy'))->post(route('orders.dispense', $cancelled), ['quantity' => 1])
            ->assertSessionHasErrors('order');
        $this->post(route('orders.dispense', $drug), ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->post(route('orders.dispense', $drug), ['quantity' => 2])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medical_orders', ['id' => $drug->id, 'completed_by' => $this->staff('pharmacy')->id]);
    }

    public function test_payment_is_idempotent_and_discharge_releases_the_bed_with_balance_preserved(): void
    {
        $case = $this->mainCase();
        $summary = 'خلاصه پیگیری آموزشی';
        $this->actingAs($this->staff('doctor'))->post(route('encounters.discharge', $case), [])
            ->assertSessionHasErrors('summary');
        $this->post(route('encounters.discharge', $case), compact('summary'))->assertSessionHasErrors('summary');
        foreach ($case->orders()->pending()->get() as $order) {
            $this->post(route('orders.cancel', $order), ['reason' => 'لغو نمونه'])->assertSessionHasNoErrors();
        }

        $this->actingAs($this->staff('finance'))->get(route('billing.show', $case))->assertOk()->assertSee('هزینه پذیرش');
        $payment = ['amount' => 100000, 'method' => 'card', 'reference' => (string) Str::uuid()];
        $this->post(route('billing.pay', $case), $payment)->assertSessionHasNoErrors();
        $this->post(route('billing.pay', $case), $payment)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $this->post(route('billing.pay', $case), array_merge($payment, ['amount' => 200000, 'reference' => (string) Str::uuid()]))
            ->assertSessionHasErrors('amount');

        $this->actingAs($this->staff('doctor'))->post(route('encounters.discharge', $case), compact('summary'))
            ->assertRedirect(route('encounters.discharge-document', $case));
        $this->get(route('encounters.discharge-document', $case))->assertOk()->assertSee($summary);
        $this->assertNull($case->bed->currentEncounter);
        $this->assertSame(150000, Billing::totals($case)['balance']);
    }

    public function test_inactive_accounts_are_rejected_at_login_and_on_existing_sessions(): void
    {
        $this->post(route('login.store'), ['email' => 'inactive@his.test', 'password' => DatabaseSeeder::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $actor = $this->staff('reception');
        $this->actingAs($actor)->get(route('dashboard'))->assertOk();
        $actor->update(['active' => false]);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_access_changes_are_audited_and_manager_exports_aggregate_data(): void
    {
        $staff = $this->staff('lab');
        $this->actingAs($this->staff('admin'))->patch(route('admin.users.update', $staff), [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'lab',
            'active' => 1, 'can_publish_lab' => 1, 'version' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($staff->fresh()->can_publish_lab);
        $this->get(route('admin.audit', ['action' => 'admin.user_updated']))->assertOk()->assertSee('تغییر تنظیمات حساب');

        $this->get(route('reports.export'))->assertForbidden();
        $this->actingAs($this->staff('manager'))->get(route('reports.show'))->assertOk();
        $export = $this->get(route('reports.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('ward_code,admissions,discharges', $export->streamedContent());
        $this->assertStringNotContainsString('0000000101', $export->streamedContent());
        $this->assertDatabaseHas('audit_events', ['action' => 'report.exported']);
    }

    private function staff(string $account): User
    {
        return User::where('email', $account.'@his.test')->firstOrFail();
    }

    private function mainCase(): Encounter
    {
        return Encounter::open()->whereHas('patient', fn ($query) => $query->where('national_id', '0000000101'))->firstOrFail();
    }
}
