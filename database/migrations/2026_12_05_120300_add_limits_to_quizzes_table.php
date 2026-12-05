<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            if (!Schema::hasColumn('quizzes', 'max_attempts')) {
                $table->unsignedTinyInteger('max_attempts')->default(3)->after('pass_mark');
            }
            if (!Schema::hasColumn('quizzes', 'time_limit')) {
                $table->unsignedSmallInteger('time_limit')->nullable()->after('max_attempts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['max_attempts', 'time_limit']);
        });
    }
};
