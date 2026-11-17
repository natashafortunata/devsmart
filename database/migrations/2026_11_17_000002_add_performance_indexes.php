<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indeks untuk kolom yang sering dipakai menyaring dan menggabungkan data. PostgreSQL tidak membuat
     * indeks otomatis untuk foreign key, sehingga pencarian per cabang/pengajuan menjadi lambat saat data bertambah.
     *
     * @var array<string, array<int, array<int, string>>>
     */
    private array $indexes = [
        'users' => [['role'], ['branch_id'], ['area_id'], ['company_id']],
        'areas' => [['company_id']],
        'branches' => [['area_id'], ['company_id']],
        'submissions' => [['company_id', 'status'], ['status', 'finished_at'], ['updated_at'], ['created_by']],
        'approval_steps' => [['status', 'role']],
        'submission_collaterals' => [['submission_id']],
        'submission_attachments' => [['submission_id']],
        'submission_logs' => [['submission_id']],
        'signatures' => [['submission_id']],
        'archive_downloads' => [['submission_id', 'counts_for_retention']],
        'delegations' => [['to_user_id', 'starts_on', 'ends_on'], ['from_user_id']],
        'loan_limits' => [['company_id', 'product_id']],
        'rate_limits' => [['company_id', 'product_id']],
        'ltv_limits' => [['company_id', 'collateral_category_id']],
        'stle_values' => [['company_id', 'effective_from']],
        'audit_logs' => [['created_at']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $columns) {
                if (! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $columns) {
                $name = $table.'_'.implode('_', $columns).'_index';
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }
};
