<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spmb_applicants', function (Blueprint $table): void {
            $table->decimal('payment_amount', 15, 2)->default(0);
            $table->boolean('is_paid')->default(false)->index();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spmb_applicants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('paid_by');
            $table->dropConstrainedForeignId('processed_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['payment_amount', 'is_paid', 'paid_at', 'admin_notes', 'processed_at']);
        });
    }
};
