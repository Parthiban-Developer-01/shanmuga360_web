<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Storage;
use Config;

class PrescriptionImage extends Model
{
    use HasFactory;

    protected $fillable = ['prescription_id', 'image_path'];

    protected $appends = ['prescription_image'];

    public function order()
    {
        return $this->belongsTo(
            \App\Models\OrderPrescription::class,
            'prescription_id',
            'id'
        );
    }

    /**
     * Appended attribute
     */
    public function getPrescriptionImageAttribute()
    {
        $img = $this->image_path ?: 'default/default_image.png';

        $img = str_replace(' ', '', $img);
        $ex  = checkImageExtension($img);

        return [
            'proxy_url' => Config::get('app.IMG_URL1'),
            'image_path' => (str_starts_with($img, 'http'))
                ? Config::get('app.IMG_URL2') . '/' . $img
                : Config::get('app.IMG_URL2') . '/' . Storage::disk('s3')->url($img) . $ex,
            'image_fit' => Config::get('app.FIT_URl'),
            'original_image' => Storage::disk('s3')->url($img),
        ];
    }
}
