<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembelian extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode', 'no_faktur', 'supplier_id', 'tgl_pembelian', 'subtotal', 'diskon', 'ppn', 'total_akhir'
    ];
    
    //Untuk generate kode pembelian
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->kode)) {
                $model->kode = $model->generateKode();
            }
        });
    }

    public function generateKode(): string
    {
        $tanggal = now()->format('Ymd');
        $lastPembelian = self::whereDate('created_at', today())
            ->orderBy('id', 'desc')
            ->first();
        
        $sequence = 1;
        if ($lastPembelian && preg_match('/-(\d+)$/', $lastPembelian->kode, $matches)) {
            $sequence = (int)$matches[1] + 1;
        }

        return 'PBL-' . $tanggal . '-' . str_pad($sequence, 3, '0', STR_PAD_LEFT);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function details()
    {
        return $this->hasMany(PembelianDetail::class);
    }
}
