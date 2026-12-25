<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('companies', 'owner_id')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table): void {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('companies', 'owner_id')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
