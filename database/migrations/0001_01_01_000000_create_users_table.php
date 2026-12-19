<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 80);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('email')->unique();
            $table->string('role', 20)->index();
            $table->boolean('active')->default(true);
            $table->boolean('can_publish_lab')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('name_key', 160);
            $table->string('national_id', 10)->unique();
            $table->date('birth_date');
            $table->string('phone', 18)->nullable();
            $table->text('allergies')->nullable();
            $table->unsignedInteger('allergy_version')->default(0);
            $table->timestamps();
            $table->index(['name_key', 'birth_date']);
        });

        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained()->restrictOnDelete();
            $table->string('code', 16)->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->unsignedBigInteger('price');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['services', 'beds', 'patients', 'users', 'wards'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
