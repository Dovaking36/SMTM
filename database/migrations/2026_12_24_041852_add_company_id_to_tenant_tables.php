<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @return list<string>
     */
    private function tenantTables(): array
    {
        return [
            'departments',
            'users',
            'ticket_statuses',
            'ticket_priorities',
            'ticket_categories',
            'sla_policies',
            'assets',
            'tickets',
            'ticket_comments',
            'ticket_attachments',
            'ticket_history',
            'knowledge_base_articles',
        ];
    }

    public function up(): void
    {
        $defaultCompanyId = DB::table('companies')->where('name', 'SMTM')->value('id');

        if ($defaultCompanyId === null) {
            $now = now();

            $defaultCompanyId = DB::table('companies')->insertGetId([
                'name' => 'SMTM',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($this->tenantTables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->foreign('company_id')
                    ->references('id')
                    ->on('companies')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });

            DB::table($tableName)
                ->whereNull('company_id')
                ->update(['company_id' => $defaultCompanyId]);

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('company_id')->nullable(false)->change();
            });
        }

        $this->replaceUniqueConstraints();
    }

    public function down(): void
    {
        $this->restoreUniqueConstraints();

        foreach (array_reverse($this->tenantTables()) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['company_id']);
                $table->dropColumn('company_id');
            });
        }
    }

    private function replaceUniqueConstraints(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropUnique('departments_name_unique');
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->unique(['company_id', 'name']);
        });

        Schema::table('ticket_statuses', function (Blueprint $table): void {
            $table->dropUnique('ticket_statuses_name_unique');
        });
        Schema::table('ticket_statuses', function (Blueprint $table): void {
            $table->unique(['company_id', 'name']);
        });

        Schema::table('ticket_priorities', function (Blueprint $table): void {
            $table->dropUnique('ticket_priorities_name_unique');
            $table->dropUnique('ticket_priorities_level_unique');
        });
        Schema::table('ticket_priorities', function (Blueprint $table): void {
            $table->unique(['company_id', 'name']);
            $table->unique(['company_id', 'level']);
        });

        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->index('parent_id');
        });
        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->dropUnique('ticket_categories_parent_id_name_unique');
        });
        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->unique(['company_id', 'parent_id', 'name']);
        });

        Schema::table('assets', function (Blueprint $table): void {
            $table->dropUnique('assets_asset_tag_unique');
            $table->dropUnique('assets_serial_number_unique');
        });
        Schema::table('assets', function (Blueprint $table): void {
            $table->unique(['company_id', 'asset_tag']);
            $table->unique(['company_id', 'serial_number']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->index('status_id');
            $table->index('assignee_id');
            $table->index('requester_id');
            $table->index('priority_id');
        });
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropUnique('tickets_ticket_number_unique');
            $table->dropIndex('tickets_status_id_created_at_index');
            $table->dropIndex('tickets_assignee_id_status_id_index');
            $table->dropIndex('tickets_requester_id_created_at_index');
            $table->dropIndex('tickets_priority_id_status_id_index');
        });
        Schema::table('tickets', function (Blueprint $table): void {
            $table->unique(['company_id', 'ticket_number']);
            $table->index(['company_id', 'status_id', 'created_at']);
            $table->index(['company_id', 'assignee_id', 'status_id']);
            $table->index(['company_id', 'requester_id', 'created_at']);
            $table->index(['company_id', 'priority_id', 'status_id']);
        });
    }

    private function restoreUniqueConstraints(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'ticket_number']);
            $table->dropIndex(['company_id', 'status_id', 'created_at']);
            $table->dropIndex(['company_id', 'assignee_id', 'status_id']);
            $table->dropIndex(['company_id', 'requester_id', 'created_at']);
            $table->dropIndex(['company_id', 'priority_id', 'status_id']);
        });
        Schema::table('tickets', function (Blueprint $table): void {
            $table->unique('ticket_number');
            $table->index(['status_id', 'created_at']);
            $table->index(['assignee_id', 'status_id']);
            $table->index(['requester_id', 'created_at']);
            $table->index(['priority_id', 'status_id']);
        });
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropIndex(['status_id']);
            $table->dropIndex(['assignee_id']);
            $table->dropIndex(['requester_id']);
            $table->dropIndex(['priority_id']);
        });

        Schema::table('assets', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'asset_tag']);
            $table->dropUnique(['company_id', 'serial_number']);
        });
        Schema::table('assets', function (Blueprint $table): void {
            $table->unique('asset_tag');
            $table->unique('serial_number');
        });

        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'parent_id', 'name']);
        });
        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->unique(['parent_id', 'name']);
        });
        Schema::table('ticket_categories', function (Blueprint $table): void {
            $table->dropIndex(['parent_id']);
        });

        Schema::table('ticket_priorities', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'name']);
            $table->dropUnique(['company_id', 'level']);
        });
        Schema::table('ticket_priorities', function (Blueprint $table): void {
            $table->unique('name');
            $table->unique('level');
        });

        Schema::table('ticket_statuses', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'name']);
        });
        Schema::table('ticket_statuses', function (Blueprint $table): void {
            $table->unique('name');
        });

        Schema::table('departments', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'name']);
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->unique('name');
        });
    }
};
