<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->enum('visible_to', ['all', 'mobile', 'browser'])->default('all')->change();
        });
    }

    public function down(): void
    {
        DB::table('slides')->where('visible_to', 'all')->update(['visible_to' => 'browser']);

        Schema::table('slides', function (Blueprint $table) {
            $table->enum('visible_to', ['mobile', 'browser'])->default('browser')->change();
        });
    }
};
