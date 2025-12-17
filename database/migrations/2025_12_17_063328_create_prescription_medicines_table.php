<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePrescriptionMedicinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('prescription_medicines', function (Blueprint $table) {
            $table->id(); 
            $table->unsignedBigInteger('order_prescription_id')->nullable();
            $table->integer('prescription_id')->nullable();
            $table->string('medicine_name')->nullable();
            $table->string('duration')->nullable();
            $table->string('dosage_type')->nullable();
            $table->json('dosage_timing')->nullable();
            $table->json('days')->nullable();
            $table->string('dosage_frequency')->nullable();
            $table->timestamps();
            $table->foreign('order_prescription_id')->references('id')->on('order_prescriptions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('prescription_medicines');
    }
}
