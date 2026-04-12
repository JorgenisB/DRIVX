<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('vin');
        });

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->text('description')->nullable()->after('category');
            $table->string('location')->nullable()->after('cost');
            $table->string('attachment_path')->nullable()->after('location');
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('category', 60);
            $table->text('description')->nullable();
            $table->date('due_at');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'due_at']);
        });

        Schema::create('vehicle_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('kind', 20)->default('note');
            $table->text('content');
            $table->date('occurred_at');
            $table->timestamps();

            $table->index(['user_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_notes');
        Schema::dropIfExists('reminders');

        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn(['description', 'location', 'attachment_path']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};