<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();
            $table->string('title', 255);
            $table->text('description');
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('category_id')->nullable()->constrained('ticket_categories')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('priority_id')->constrained('ticket_priorities')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('status_id')->constrained('ticket_statuses')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('asset_id')->nullable()->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('sla_policy_id')->nullable()->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('first_response_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('closed_at')->nullable();

            $table->index(['status_id', 'created_at']);
            $table->index(['assignee_id', 'status_id']);
            $table->index(['requester_id', 'created_at']);
            $table->index(['priority_id', 'status_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
