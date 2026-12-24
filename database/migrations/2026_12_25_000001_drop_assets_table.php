<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tickets', 'asset_id')) {
            Schema::table('tickets', function (Blueprint $table): void {
                $table->dropForeign(['asset_id']);
                $table->dropColumn('asset_id');
            });
        }

        Schema::dropIfExists('assets');
    }

    public function down(): void
    {
        // Активы удалены из приложения намеренно — откат не предусмотрен.
    }
};
