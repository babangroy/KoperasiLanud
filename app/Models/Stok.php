<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stok extends Model
{
    use HasFactory;

    protected $fillable = [
        'barang_id', 'pembelian_detail_id', 'stok'
    ];

    public function barang()
    {
        return $this->BelongsTo(Barang::class);
    }

    public function detail()
    {
        return $this->belongsTo(PembelianDetail::class);
    }
}
