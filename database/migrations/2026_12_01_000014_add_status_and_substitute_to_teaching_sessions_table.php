<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('teaching_sessions', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->after('session_date');
            $table->foreignId('substitute_tutor_id')->nullable()->after('tutor_id')->constrained('users')->nullOnDelete();
            $table->date('rescheduled_to')->nullable()->after('substitute_tutor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teaching_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('substitute_tutor_id');
            $table->dropColumn(['status', 'rescheduled_to']);
        });
    }
};
