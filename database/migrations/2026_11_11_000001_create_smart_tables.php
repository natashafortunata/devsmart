<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('logo_color', 7)->default('#B08934');
            $table->boolean('director_has_access')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('role', 30)->after('password');
            $table->string('position')->nullable()->after('role');
            $table->foreignId('company_id')->nullable()->after('position')->constrained()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->after('area_id')->constrained()->nullOnDelete();
            $table->boolean('is_alternate')->default(false)->after('branch_id');
            $table->boolean('is_active')->default(true)->after('is_alternate');
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('is_active');
            $table->timestamp('locked_at')->nullable()->after('failed_attempts');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('collateral_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('requires_karat')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        /* Master Pinjaman: limit pencairan per produk dan jabatan. */
        Schema::create('loan_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('level', 30);
            $table->decimal('min_amount', 15, 2)->default(0);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->timestamps();
        });

        /* Master Sewa: rate sewa modal per produk dan jabatan. */
        Schema::create('rate_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('level', 30);
            $table->decimal('min_rate', 5, 2);
            $table->decimal('max_rate', 5, 2)->nullable();
            $table->timestamps();
        });

        /* Master LTV: LTV per kategori barang jaminan dan jabatan. */
        Schema::create('ltv_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collateral_category_id')->constrained()->cascadeOnDelete();
            $table->string('level', 30);
            $table->decimal('min_ltv', 6, 2)->default(0);
            $table->decimal('max_ltv', 6, 2)->nullable();
            $table->timestamps();
        });

        /* Master STLE: STLE normal per perusahaan. */
        Schema::create('stle_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->decimal('value', 15, 2);
            $table->date('effective_from');
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('submitted_by')->nullable()->constrained('users');
            $table->string('status', 30)->default('draf');
            $table->unsignedSmallInteger('current_sequence')->nullable();
            $table->json('deviation_types');
            $table->string('transaction_type', 20);
            $table->foreignId('product_id')->constrained();
            $table->foreignId('collateral_category_id')->constrained();
            $table->unsignedTinyInteger('karat')->nullable();
            $table->string('customer_name');
            $table->string('customer_address')->nullable();
            $table->string('collateral_description');
            $table->decimal('disbursement', 15, 2);
            $table->decimal('total_outstanding', 15, 2)->nullable();
            $table->decimal('appraisal', 15, 2)->nullable();
            $table->decimal('stle', 15, 2)->nullable();
            $table->decimal('loan_limit_normal', 15, 2)->nullable();
            $table->decimal('ltv_normal', 6, 2)->nullable();
            $table->decimal('ltv_requested', 6, 2)->nullable();
            $table->decimal('rate_normal', 5, 2)->nullable();
            $table->decimal('rate_requested', 5, 2)->nullable();
            $table->json('existing_facility')->nullable();
            $table->json('reasons');
            $table->string('route_level', 30)->nullable();
            $table->boolean('requires_wet_signature')->default(false);
            $table->string('wet_signature_path')->nullable();
            $table->foreignId('wet_signature_uploaded_by')->nullable()->constrained('users');
            $table->timestamp('wet_signature_uploaded_at')->nullable();
            $table->string('sbg_number')->nullable()->index();
            $table->foreignId('sbg_updated_by')->nullable()->constrained('users');
            $table->timestamp('sbg_updated_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('final_pdf_path')->nullable();
            $table->timestamps();

            $table->index(['status', 'branch_id']);
        });

        Schema::create('submission_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('role', 30);
            $table->unsignedTinyInteger('sheet')->default(1);
            $table->boolean('is_wet_signature')->default(false);
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['submission_id', 'sequence']);
        });

        Schema::create('signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_step_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 20);
            $table->string('signer_name');
            $table->string('signer_position');
            $table->string('image_path');
            $table->string('verification_code', 40)->unique();
            $table->timestamp('signed_at');
            $table->timestamps();
        });

        Schema::create('submission_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('archive_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->boolean('counts_for_retention')->default(false);
            $table->timestamp('downloaded_at')->useCurrent();
        });

        Schema::create('delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('action', 20);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['notifications', 'audit_logs', 'delegations', 'archive_downloads', 'submission_logs', 'signatures', 'approval_steps', 'submission_attachments', 'submissions', 'stle_values', 'ltv_limits', 'rate_limits', 'loan_limits', 'collateral_categories', 'products'] as $tableName) {
            Schema::dropIfExists($tableName);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('area_id');
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['username', 'role', 'position', 'is_alternate', 'is_active', 'failed_attempts', 'locked_at']);
        });

        foreach (['branches', 'areas', 'companies'] as $tableName) {
            Schema::dropIfExists($tableName);
        }
    }
};
