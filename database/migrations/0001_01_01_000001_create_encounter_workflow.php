<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('ward_id')->constrained()->restrictOnDelete();
            $table->foreignId('bed_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('admitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('discharged_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->timestamp('admitted_at')->index();
            $table->timestamp('discharged_at')->nullable()->index();
            $table->text('summary')->nullable();
            $table->unsignedInteger('assignment_version')->default(0);
            $table->timestamps();

            $table->index(['doctor_id', 'discharged_at']);
            $table->index(['ward_id', 'discharged_at']);
        });

        DB::statement('CREATE UNIQUE INDEX one_open_encounter_per_bed ON encounters (bed_id) WHERE discharged_at IS NULL AND bed_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX one_open_encounter_per_patient ON encounters (patient_id) WHERE discharged_at IS NULL');

        Schema::create('medical_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->string('status', 20);
            $table->boolean('urgent')->default(false);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity')->default(1);
            $table->text('instructions')->nullable();
            $table->string('sample_code', 24)->nullable()->unique();
            $table->text('result')->nullable();
            $table->unsignedInteger('result_version')->default(0);
            $table->foreignId('completed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'urgent', 'created_at']);
            $table->index(['encounter_id', 'status']);
        });

        Schema::create('clinical_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('systolic');
            $table->unsignedInteger('diastolic');
            $table->unsignedInteger('pulse');
            $table->decimal('temperature', 4, 1);
            $table->unsignedInteger('oxygen');
            $table->timestamps();
        });

        Schema::create('nursing_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('medical_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('performed');
            $table->text('details');
            $table->timestamps();
        });

        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('medical_order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('description', 120);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->string('method', 16);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 50)->index();
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_events', 'payments', 'charges', 'nursing_actions', 'vitals', 'clinical_entries', 'medical_orders', 'encounters'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
