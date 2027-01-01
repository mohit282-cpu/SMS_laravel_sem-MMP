<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRegistrationLookupIndexToAssessmentResults extends Migration
{
    public function up()
    {
        if (Schema::hasTable('assessment_results')) {
            Schema::table('assessment_results', function (Blueprint $table) {
                $table->index(['registration_no', 'is_published'], 'idx_ar_reg_lookup');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('assessment_results')) {
            Schema::table('assessment_results', function (Blueprint $table) {
                $table->dropIndex('idx_ar_reg_lookup');
            });
        }
    }
}
