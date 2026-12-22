<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

    /**
     * Not while a bus is on version 2: without its version the relay would give its messages to an aibus that skips them.
     */
    public function down(): void
    {
        $moved = DB::table('buses')->where('standard', '>', 1)->orderBy('name')->pluck('name');
        if ($moved->isNotEmpty()) {
            throw new RuntimeException('This cannot be undone: '.$moved->implode(', ').($moved->count() === 1 ? ' is' : ' are').' on version 2 of the message standard.');
        }

        Schema::table('bus_items', function (Blueprint $table): void {
            $table->dropColumn(['reviewers', 'places']);
        });

        Schema::table('buses', function (Blueprint $table): void {
            $table->dropColumn('standard');
        });
    }
};
