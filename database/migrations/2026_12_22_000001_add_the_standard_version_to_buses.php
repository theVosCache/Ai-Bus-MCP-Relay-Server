<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each bus is on a version of the message standard; the buses there are now stay on version 1. A PR on version 2 asks
 * for a number of reviewers, and the item keeps who holds a review place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table): void {
            $table->unsignedTinyInteger('standard')->default(1)->after('name');
        });

        Schema::table('bus_items', function (Blueprint $table): void {
            $table->unsignedInteger('reviewers')->nullable()->after('holder');
            $table->json('places')->nullable()->after('reviewers');
        });
    }

    public function down(): void
    {
        Schema::table('bus_items', function (Blueprint $table): void {
            $table->dropColumn(['reviewers', 'places']);
        });

        Schema::table('buses', function (Blueprint $table): void {
            $table->dropColumn('standard');
        });
    }
};
