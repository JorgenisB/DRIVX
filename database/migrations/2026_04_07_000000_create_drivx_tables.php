<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('license_plate', 30)->nullable();
            $table->string('vin', 40)->nullable();
            $table->unsignedInteger('current_odometer')->default(0);
            $table->string('preferred_distance_unit', 5)->default('km');
            $table->string('preferred_volume_unit', 5)->default('l');
            $table->string('preferred_currency', 3)->default('USD');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'name']);
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 60);
            $table->date('performed_at');
            $table->unsignedInteger('odometer')->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->date('next_due_at')->nullable();
            $table->unsignedInteger('next_due_odometer')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'performed_at']);
            $table->index(['vehicle_id', 'next_due_at']);
        });

        Schema::create('fuel_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('occurred_at');
            $table->unsignedInteger('odometer');
            $table->decimal('volume', 10, 3);
            $table->decimal('total_cost', 10, 2);
            $table->decimal('price_per_unit', 10, 3)->nullable();
            $table->string('fuel_type', 50)->nullable();
            $table->string('station_name')->nullable();
            $table->boolean('is_full_tank')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'occurred_at']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 60);
            $table->decimal('amount', 10, 2);
            $table->date('occurred_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('fuel_entries');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('vehicles');
    }
};