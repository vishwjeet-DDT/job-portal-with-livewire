<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_hot')->default(false)->index()->after('status');
            $table->timestamp('hot_listed_at')->nullable()->after('is_hot');
            $table->unsignedBigInteger('hot_listed_by')->nullable()->after('hot_listed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_hot', 'hot_listed_at', 'hot_listed_by']);
        });
    }
};
