<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderPrescription extends Model
{
    use HasFactory;

    protected $appends = ['prescription_images'];

    protected $fillable = [
        'order_id',
        'pre_scription_notes',
        'type',
        'title',
        'file_path'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function prescriptionMedicines()
    {
        return $this->hasMany(PrescriptionMedicine::class);
    }

    public function prescriptionImages()
    {
        return $this->hasMany(
            PrescriptionImage::class,
            'prescription_id',
            'id'
        );
    }

    public function getPrescriptionImagesAttribute()
    {
        // Use the relationship query to avoid accessing as a raw property
        $images = $this->prescriptionImages()->get();

        if (!$images || $images->isEmpty()) {
            return [];
        }

        // Return an array of image objects (proxy_url, image_path, image_fit, original_image, etc.)
        return $images->map(function ($image) {
            return $image->prescription_image;
        })->values()->toArray();
    }
}
