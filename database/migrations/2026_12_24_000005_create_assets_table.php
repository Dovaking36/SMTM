<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 100)->unique();
            $table->string('type', 100);
            $table->string('name', 150);
            $table->string('serial_number', 150)->nullable()->unique();
            $table->string('manufacturer', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->string('status', 50);
            $table->date('purchase_date')->nullable();
            $table->date('warranty_until')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
