<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Penjualan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_nota',
        'anggota_id',
        'tanggal',
        'metode_pembayaran',
        'status_pembayaran',        
        'total',
        'diskon',
        'ppn',
        'grand_total',
        'user_id',
    ];

    protected $dates = ['tanggal'];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class, 'anggota_id');
    }

    public function details()
    {
        return $this->hasMany(PenjualanDetail::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTotalModalAttribute()
    {
        $total = 0;
        
        foreach ($this->details as $detail) {
            $harga = DB::table('hargas')
                ->where('barang_id', $detail->barang_id)
                ->where('pembelian_detail_id', $detail->pembelian_detail_id)
                ->first();
                
            $total += ($harga->modal ?? 0) * $detail->qty;
        }
        
        return $total;
    }

    public static function generateNomorNota(): string
    {
        $prefix = 'KSR-' . now()->format('Ymd') . '-';
        $countToday = static::whereDate('tanggal', now()->toDateString())->count() + 1;
        $number = str_pad($countToday, 4, '0', STR_PAD_LEFT);
        return $prefix . $number;
    }

}
 