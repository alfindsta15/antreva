<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Dinamai app_notifications agar tidak bentrok dengan tabel bawaan Laravel `notifications`.
        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 50);
            $t->string('title');
            $t->text('body')->nullable();
            $t->jsonb('data')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('platform', 10);
            $t->string('fcm_token')->unique();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->unique()->constrained('queue_tickets')->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('plan', 30);
            $t->string('status', 20)->default('active');
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->nullable();
            $t->jsonb('limits')->nullable();
            $t->timestamps();
            $t->index(['business_id', 'status']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('entity_type', 60)->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->jsonb('old_values')->nullable();
            $t->jsonb('new_values')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamps();
            $t->index(['entity_type', 'entity_id']);
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'subscriptions', 'reviews', 'devices', 'app_notifications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
