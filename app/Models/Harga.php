<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Harga extends Model
{
    use HasFactory;

    protected $fillable = [
        'barang_id', 'pembelian_detail_id','modal', 'harga'
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function detail()
    {
        return $this->belongsTo(PembelianDetail::class, 'pembelian_detail_id');
    }
}
