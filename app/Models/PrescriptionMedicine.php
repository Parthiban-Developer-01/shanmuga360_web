<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrescriptionMedicine extends Model
{
    use HasFactory;

    protected $fillable=['order_prescription_id','prescription_id','medicine_name','duration','dosage_type','dosage_timing','days','dosage_frequency'];


    public function prescription()
    {
        return $this->belongsTo(OrderPrescription::class, 'order_prescription_id');
    }

}

