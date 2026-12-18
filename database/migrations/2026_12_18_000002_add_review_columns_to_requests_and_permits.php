<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('reviewed_by');
            $table->index('status');
        });

        Schema::table('permits', function (Blueprint $table) {
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('reviewed_by');
            $table->foreignId('renewal_of_id')->nullable()->after('expiry_date')->constrained('permits')->nullOnDelete();
            $table->index('status');
        });

        // Supporting files now live in the documents table (polymorphic).
        Schema::table('permits', function (Blueprint $table) {
            $table->dropColumn('related_documents');
        });
    }

    public function down(): void
    {
        Schema::table('permits', function (Blueprint $table) {
            $table->json('related_documents')->nullable();
        });

        Schema::table('permits', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('renewal_of_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn('rejection_reason');
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn('rejection_reason');
        });
    }
};
