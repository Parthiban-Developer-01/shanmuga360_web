<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderPrescriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('order_id')->unsigned()->nullable()->index();
            $table->string('pre_scription_notes')->nullable();
            $table->integer('type')->nullable()->comment('1: digital, 2: manual');
            $table->string('title')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_prescriptions');
    }
}
