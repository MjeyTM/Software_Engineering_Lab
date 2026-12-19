<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Audit
{
    public const LABELS = [
        'auth.login' => 'ورود به سامانه',
        'auth.logout' => 'خروج از سامانه',
        'patient.created' => 'ایجاد پرونده بیمار',
        'patient.viewed' => 'مشاهده اطلاعات هویتی بیمار',
        'encounter.opened' => 'ثبت مراجعه',
        'encounter.assignment_changed' => 'تغییر تخت یا پزشک',
        'chart.viewed' => 'مشاهده پرونده بالینی',
        'chart.allergies_updated' => 'ویرایش حساسیت‌ها',
        'chart.entry_added' => 'ثبت یادداشت یا تشخیص',
        'chart.vitals_added' => 'ثبت علائم حیاتی',
        'chart.nursing_action_added' => 'ثبت اقدام پرستاری',
        'order.created' => 'ثبت دستور',
        'order.care_completed' => 'تکمیل دستور مراقبت',
        'order.viewed' => 'مشاهده جزئیات دستور',
        'order.cancelled' => 'لغو دستور',
        'order.priority_changed' => 'تغییر اولویت آزمایش',
        'order.draft_saved' => 'ثبت پیش‌نویس آزمایش',
        'order.lab_published' => 'انتشار نتیجه آزمایش',
        'order.imaging_reported' => 'ثبت گزارش تصویربرداری',
        'order.dispensed' => 'تحویل دارو',
        'invoice.viewed' => 'مشاهده صورتحساب',
        'invoice.payment_added' => 'ثبت پرداخت',
        'encounter.discharged' => 'ترخیص بیمار',
        'discharge.viewed' => 'مشاهده برگه ترخیص',
        'admin.user_created' => 'ایجاد کاربر',
        'admin.user_updated' => 'تغییر تنظیمات حساب',
        'admin.ward_created' => 'ایجاد بخش',
        'admin.bed_created' => 'ایجاد تخت',
        'admin.bed_updated' => 'تغییر وضعیت تخت',
        'admin.service_created' => 'ایجاد خدمت',
        'admin.service_updated' => 'تغییر تعرفه یا وضعیت خدمت',
        'report.exported' => 'دریافت گزارش تجمیعی',
    ];

    public static function record(User $actor, string $action, string $subject, ?int $id = null, array $details = []): void
    {
        DB::table('audit_events')->insert([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject,
            'subject_id' => $id,
            'details' => $details ? json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now(),
        ]);
    }
}
