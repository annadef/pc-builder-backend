<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('builds')->where('status', 'draft')->update(['status' => 'saved']);

        Schema::table('builds', function (Blueprint $table) {
            $table->string('status')->default('saved')->change();
        });
    }

    public function down(): void
    {
        Schema::table('builds', function (Blueprint $table) {
            $table->string('status')->default('draft')->change();
        });
    }
};
