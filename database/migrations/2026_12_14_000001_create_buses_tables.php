<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buses', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40)->unique();
            $table->unsignedBigInteger('last_seq')->default(0);
            $table->timestamps();
        });

        Schema::create('bus_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['bus_id', 'user_id']);
        });

        Schema::create('bus_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('seq');
            $table->string('item_id', 9)->nullable();
            $table->string('type', 20);
            $table->string('writer', 90);
            $table->string('addressed_to', 90)->nullable();
            $table->text('text');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('client_ref', 100);
            $table->timestamp('created_at');
            $table->unique(['bus_id', 'seq']);
            $table->unique(['bus_id', 'user_id', 'client_ref']);
            $table->index(['bus_id', 'item_id']);
        });

        Schema::create('bus_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->string('item_id', 9);
            $table->string('type', 20);
            $table->string('state', 20);
            $table->string('poster', 90);
            $table->string('addressed_to', 90)->nullable();
            $table->string('holder', 90)->nullable();
            $table->string('project', 40)->nullable();
            $table->string('tldr', 200);
            $table->unsignedInteger('depth')->default(0);
            $table->unsignedBigInteger('last_seq');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['bus_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_items');
        Schema::dropIfExists('bus_events');
        Schema::dropIfExists('bus_user');
        Schema::dropIfExists('buses');
    }
};
