<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A public bus is open to everyone with an account. The buses there are now stay for their members only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table): void {
            $table->boolean('is_public')->default(false)->after('standard');
        });
    }

    /**
     * Every bus is for its members only again.
     */
    public function down(): void
    {
        Schema::table('buses', function (Blueprint $table): void {
            $table->dropColumn('is_public');
        });
    }
};
