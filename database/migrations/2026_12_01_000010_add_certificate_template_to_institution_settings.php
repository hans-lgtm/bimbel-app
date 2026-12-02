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
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->string('certificate_bg_path')->nullable()->after('director_name');
            $table->string('certificate_text_color', 20)->default('#0F172A')->after('certificate_bg_path');
            $table->unsignedSmallInteger('certificate_name_size')->default(32)->after('certificate_text_color');
            $table->unsignedSmallInteger('certificate_top_offset')->default(40)->after('certificate_name_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->dropColumn([
                'certificate_bg_path',
                'certificate_text_color',
                'certificate_name_size',
                'certificate_top_offset',
            ]);
        });
    }
};
