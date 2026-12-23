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
        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->date('period');
            $table->string('status', 20)->default('draft');
            $table->decimal('registration_revenue', 15, 2)->nullable();
            $table->decimal('course_revenue', 15, 2)->nullable();
            $table->unsignedInteger('active_students_count')->nullable();
            $table->unsignedInteger('new_students_count')->nullable();
            $table->unsignedInteger('leaving_students_count')->nullable();
            $table->unsignedInteger('on_leave_students_count')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'period']);
            $table->index(['period', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};
