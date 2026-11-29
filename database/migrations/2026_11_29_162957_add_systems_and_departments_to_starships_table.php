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
        Schema::table('starships', function (Blueprint $table) {
            $table->unsignedTinyInteger('engines')->default(0)->after('space_frame');
            $table->unsignedTinyInteger('computers')->default(0)->after('engines');
            $table->unsignedTinyInteger('weapons')->default(0)->after('computers');
            $table->unsignedTinyInteger('structure')->default(0)->after('weapons');
            $table->unsignedTinyInteger('sensors')->default(0)->after('structure');
            $table->unsignedTinyInteger('communications')->default(0)->after('sensors');
            $table->unsignedTinyInteger('command')->default(0)->after('communications');
            $table->unsignedTinyInteger('security')->default(0)->after('command');
            $table->unsignedTinyInteger('science')->default(0)->after('security');
            $table->unsignedTinyInteger('conn')->default(0)->after('science');
            $table->unsignedTinyInteger('engineering')->default(0)->after('conn');
            $table->unsignedTinyInteger('medicine')->default(0)->after('engineering');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('starships', function (Blueprint $table) {
            $table->dropColumn(['engines', 'computers', 'weapons', 'structure', 'sensors', 'communications', 'command', 'security', 'science', 'conn', 'engineering', 'medicine']);
        });
    }
};
