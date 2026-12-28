<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->string('status', 20)->default('booked'); // booked, cancelled, completed, no_show
            $t->foreignId('reschedule_of')->nullable()->constrained('appointments')->nullOnDelete();
            $t->timestamp('reminder_sent_at')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'starts_at']);
            $t->index(['branch_id', 'service_id', 'starts_at']);
        });

        Schema::create('queue_counters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->date('queue_date');
            $t->unsignedInteger('last_number')->default(0);
            $t->timestamps();
            $t->unique(['branch_id', 'service_id', 'queue_date']);
        });

        Schema::create('queue_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->date('queue_date');
            $t->unsignedInteger('sequence_number');
            $t->string('display_number', 20);
            $t->string('status', 20)->default('waiting');
            $t->string('source', 20)->default('app'); // app, walk_in, appointment
            $t->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('called_at')->nullable();
            $t->timestamp('serving_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('served_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('skip_reason')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->unsignedSmallInteger('recall_count')->default(0);
            $t->timestamps();
            $t->unique(['branch_id', 'service_id', 'queue_date', 'sequence_number'], 'queue_tickets_sequence_unique');
            $t->index(['branch_id', 'service_id', 'queue_date', 'status'], 'queue_tickets_lookup');
            $t->index(['customer_id', 'created_at']);
        });

        // Satu tiket aktif per pelanggan per layanan (hanya PostgreSQL & SQLite yang mendukung partial index).
        DB::statement("CREATE UNIQUE INDEX queue_tickets_one_active_per_service
            ON queue_tickets (customer_id, service_id)
            WHERE status IN ('waiting','called','serving')");

        Schema::create('queue_ticket_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('queue_tickets')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->jsonb('meta')->nullable();
            $t->timestamps();
            $t->index(['ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_ticket_events');
        DB::statement('DROP INDEX IF EXISTS queue_tickets_one_active_per_service');
        Schema::dropIfExists('queue_tickets');
        Schema::dropIfExists('queue_counters');
        Schema::dropIfExists('appointments');
    }
};
