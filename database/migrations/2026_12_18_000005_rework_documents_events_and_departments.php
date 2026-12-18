<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BR-05: documents link to their parent record (permit, request, project...)
        // through a real polymorphic relation and keep file + version metadata.
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['link', 'related_entity']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->nullableMorphs('documentable');
            $table->string('disk', 30)->default('local');
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('version')->default(1);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('target_audience')->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('created_by')->constrained('departments')->nullOnDelete();
        });

        // English label for departments (the name column stays Arabic).
        Schema::table('departments', function (Blueprint $table) {
            $table->string('name_en', 100)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropMorphs('documentable');
            $table->dropColumn(['disk', 'path', 'original_name', 'mime_type', 'size', 'version']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->string('link', 500)->default('');
            $table->string('related_entity', 100)->default('');
        });
    }
};
