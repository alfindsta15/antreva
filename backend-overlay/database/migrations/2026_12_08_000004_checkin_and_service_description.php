<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('queue_tickets', function (Blueprint $t) {
            $t->timestamp('arrived_at')->nullable();
            $t->timestamp('passed_at')->nullable();
        });

        Schema::table('services', function (Blueprint $t) {
            $t->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('queue_tickets', function (Blueprint $t) {
            $t->dropColumn(['arrived_at', 'passed_at']);
        });
        Schema::table('services', function (Blueprint $t) {
            $t->dropColumn('description');
        });
    }
};
