<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAssessmentResultsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('assessments')) {
            Schema::create('assessments', function (Blueprint $table) {
                $table->id();
                $table->string('institution_name', 150)->nullable();
                $table->string('department_name', 150)->nullable();
                $table->unsignedInteger('department_id')->nullable();
                $table->string('title', 200);
                $table->string('academic_year', 50)->nullable();
                $table->string('semester', 50)->nullable();
                $table->date('assessment_date')->nullable();
                $table->date('generated_date')->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->text('header_text')->nullable();
                $table->text('footer_text')->nullable();
                $table->string('pass_rule', 40)->default('all_subjects');
                $table->boolean('is_published')->default(false);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['academic_year', 'semester'], 'idx_assessments_year_sem');
                $table->index('is_published', 'idx_assessments_published');
                $table->index('title', 'idx_assessments_title');

                if (Schema::hasTable('departments')) {
                    $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                }
            });
        }

        if (!Schema::hasTable('assessment_results')) {
            Schema::create('assessment_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assessment_id');
                $table->unsignedInteger('student_record_id')->nullable();
                $table->string('public_token', 64)->unique();
                $table->string('student_name', 150);
                $table->string('normalized_name', 150);
                $table->string('roll_no', 60);
                $table->string('dob', 40)->nullable();
                $table->string('semester', 50)->nullable();
                $table->string('department_name', 150)->nullable();
                $table->string('academic_year', 50)->nullable();
                $table->string('registration_no', 80)->nullable();
                $table->decimal('total_full_marks', 8, 2)->default(0);
                $table->decimal('total_pass_marks', 8, 2)->default(0);
                $table->decimal('total_obtained_marks', 8, 2)->default(0);
                $table->decimal('percentage', 6, 2)->default(0);
                $table->string('overall_status', 20)->default('Fail');
                $table->boolean('is_published')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->unique(['assessment_id', 'roll_no'], 'uq_assessment_roll');
                $table->index(['normalized_name', 'roll_no', 'is_published'], 'idx_ar_lookup');
                $table->index(['academic_year', 'semester'], 'idx_ar_year_sem');

                $table->foreign('assessment_id')->references('id')->on('assessments')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('assessment_result_subjects')) {
            Schema::create('assessment_result_subjects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assessment_result_id');
                $table->unsignedInteger('subject_id')->nullable();
                $table->string('subject_name', 150);
                $table->decimal('full_marks', 7, 2);
                $table->decimal('pass_marks', 7, 2);
                $table->decimal('obtained_marks', 7, 2);
                $table->decimal('attendance_percentage', 5, 2)->nullable();
                $table->string('remarks', 20);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index('assessment_result_id', 'idx_ars_result_id');
                $table->foreign('assessment_result_id')->references('id')->on('assessment_results')->onDelete('cascade');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('assessment_result_subjects');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessments');
    }
}
