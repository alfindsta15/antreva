<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('category', 30)->default('other');
            $t->string('logo_path')->nullable();
            $t->string('status', 20)->default('active');
            $t->jsonb('settings')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['category', 'status']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained('roles');
            $t->foreignId('business_id')->nullable()->constrained('businesses');
            $t->string('phone', 30)->nullable()->unique();
            $t->string('locale', 5)->default('id');
            $t->string('avatar_path')->nullable();
            $t->string('status', 20)->default('active');
            $t->timestamp('last_login_at')->nullable();
            $t->softDeletes();
            $t->index(['role_id', 'business_id']);
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('address')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('timezone', 50)->default('Asia/Jakarta');
            $t->string('phone', 30)->nullable();
            $t->string('status', 20)->default('active');
            $t->jsonb('operating_hours')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['business_id', 'status']);
            $t->index(['lat', 'lng']);
        });

        Schema::create('staff_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->string('position')->nullable();
            $t->string('counter_label')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['user_id', 'branch_id']);
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('category', 50)->nullable();
            $t->string('prefix', 5)->default('A');
            $t->unsignedSmallInteger('duration_minutes')->default(10);
            $t->unsignedInteger('max_daily_tickets')->nullable();
            $t->boolean('requires_appointment')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['business_id', 'is_active']);
        });

        Schema::create('branch_service', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('daily_limit')->nullable();
            $t->timestamps();
            $t->unique(['branch_id', 'service_id']);
        });

        Schema::create('service_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 0=Minggu .. 6=Sabtu
            $t->time('open_time');
            $t->time('close_time');
            $t->unsignedSmallInteger('slot_minutes')->default(30);
            $t->unsignedSmallInteger('capacity_per_slot')->default(1);
            $t->timestamps();
            $t->index(['branch_id', 'service_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_schedules');
        Schema::dropIfExists('branch_service');
        Schema::dropIfExists('services');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('branches');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropConstrainedForeignId('business_id');
            $t->dropColumn(['phone', 'locale', 'avatar_path', 'status', 'last_login_at', 'deleted_at']);
        });
        Schema::dropIfExists('businesses');
        Schema::dropIfExists('roles');
    }
};
