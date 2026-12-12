<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One signed contract per loan: the particulars captured at signing and the three signatures.
        Schema::create('loan_agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants');
            $table->foreignUuid('loan_id')->unique()->constrained('loans');
            $table->string('reference', 32);
            $table->string('terms_version', 16);
            $table->json('particulars')->nullable();
            $table->foreignUuid('guarantor_id')->nullable()->constrained('guarantors');
            $table->boolean('terms_explained')->default(false);
            $table->longText('borrower_signature')->nullable();
            $table->timestamp('borrower_signed_at')->nullable();
            $table->longText('guarantor_signature')->nullable();
            $table->timestamp('guarantor_signed_at')->nullable();
            $table->uuid('official_id')->nullable();
            $table->longText('official_signature')->nullable();
            $table->timestamp('official_signed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->index(['tenant_id', 'completed_at'], 'loan_agreements_completed_idx');
        });

        // The contract lists the borrower's and the guarantor's pledged items separately.
        Schema::table('collateral', function (Blueprint $table) {
            $table->string('pledged_by', 16)->default('borrower')->after('application_id');
        });
    }

    public function down(): void
    {
        Schema::table('collateral', fn (Blueprint $table) => $table->dropColumn('pledged_by'));
        Schema::dropIfExists('loan_agreements');
    }
};
