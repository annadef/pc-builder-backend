<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('required_for_complete')->default(false)->after('sort_order');
            $table->boolean('optional_for_complete')->default(false)->after('required_for_complete');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['required_for_complete', 'optional_for_complete']);
        });
    }
};
