<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // R3: what a citizen owes (property tax, utilities, permit fees).
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->constrained('citizens')->restrictOnDelete();
            $table->string('bill_type', 50); // property_tax, water, electricity, waste, permit_fee
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('due_date');
            $table->enum('status', ['unpaid', 'paid', 'cancelled'])->default('unpaid');
            $table->nullableMorphs('billable'); // e.g. the permit a permit_fee belongs to
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['citizen_id', 'status']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->after('citizen_id')->constrained('bills')->restrictOnDelete();
            $table->string('method', 30)->nullable()->after('payment_type'); // online_mock, cash, bank_transfer
            $table->foreignId('recorded_by')->nullable()->after('receipt_number')->constrained('users')->nullOnDelete();
        });

        // R3: municipal budgets per department and year.
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->decimal('amount', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['department_id', 'fiscal_year']);
        });

        // R3/R4: expenses for financial reports and project expenditure.
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->string('category', 50);
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('budgets');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropConstrainedForeignId('bill_id');
            $table->dropColumn('method');
        });

        Schema::dropIfExists('bills');
    }
};
