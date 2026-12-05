<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            if (!Schema::hasColumn('certificates', 'reference')) {
                $table->string('reference', 32)->nullable()->unique()->after('course_id');
            }
            if (!Schema::hasColumn('certificates', 'final_score')) {
                $table->unsignedTinyInteger('final_score')->nullable()->after('reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['reference', 'final_score']);
        });
    }
};
