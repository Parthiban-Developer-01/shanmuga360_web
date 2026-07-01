<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddConsultanticonToClientPreferences extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('client_preferences', 'consultanticon')) {
            Schema::table('client_preferences', function (Blueprint $table) {
                $table->text('consultanticon')->nullable()->after('appointmenticon');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('client_preferences', 'consultanticon')) {
            Schema::table('client_preferences', function (Blueprint $table) {
                $table->dropColumn('consultanticon');
            });
        }
    }
}
