<?php

namespace App\Filament\Resources\Pembelians\Pages;

use App\Filament\Resources\Pembelians\PembelianResource;
use App\Models\Harga;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\PergerakanStok;
use App\Models\Stok;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreatePembelian extends CreateRecord
{
    protected static string $resource = PembelianResource::class;

    public function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data){

            //Simpan ke Pembelian
            $pembelian = Pembelian::create([
                'no_faktur' => $data['no_faktur'],
                'supplier_id' => $data['supplier_id'],
                'tgl_pembelian' => $data['tgl_pembelian'],
                'subtotal' => $data['subtotal'],
                'diskon' => $data['diskon'],
                'ppn' => $data['ppn'],
                'total_akhir' => $data['total_akhir']
            ]);

            $details = $data['detail_barang'];
            $totalsub = collect($details)->sum(fn($d) => $d['jumlah'] * $d['harga']);
            $totaldisk = $data['diskon'] ?? 0;
            $totalppn = $data['ppn'] ?? 0;

            foreach ($details as $detail)
            {
                $subtotal = $detail['jumlah'] * $detail['harga'];
                $diskperitem = $totalsub > 0 ? ($subtotal / $totalsub) * $totaldisk : 0;
                $ppnperitem = ($subtotal - $diskperitem) * ($totalppn / 100);
                $totalAkhir = $subtotal - $diskperitem + $ppnperitem;

                //Simpan Ke Pembelian Detail
                $pembelianDetail = PembelianDetail::create([
                    'pembelian_id' => $pembelian->id,
                    'barang_id' => $detail['barang_id'],
                    'exp_date' => $detail['exp_date'],
                    'jumlah' => $detail['jumlah'],
                    'tersedia' => $detail['jumlah'],
                    'harga' => $detail['harga'],
                    'subtotal' => $subtotal,
                    'diskon' => $diskperitem,
                    'ppn' => $ppnperitem,
                    'total_akhir' => $totalAkhir
                ]);

                //Simpan Ke Harga
                $modal = $totalAkhir / $detail['jumlah'];
                Harga::create([
                'barang_id' => $detail['barang_id'],
                'pembelian_detail_id' => $pembelianDetail->id,
                'modal' => $modal,
                'harga' => 0,
                ]);

                $lastHistori = PergerakanStok::where('barang_id', $detail['barang_id'])
                    ->latest('id')
                    ->first();
                
                $jlhsebelum = $lastHistori?->sesudah ?? 0;
                $jlhperubahan = $detail['jumlah'];
                $jlhsesudah = $jlhsebelum + $jlhperubahan;

                //Simpan Ke Pergerakan Stok
                PergerakanStok::create([
                    'barang_id' => $detail['barang_id'],
                    'pembelian_detail_id' => $pembelianDetail->id,
                    'proses' => 'Pembelian',
                    'sebelum' => $jlhsebelum,
                    'perubahan' => $jlhperubahan,
                    'sesudah' => $jlhsesudah,
                ]);

                //Simpan Stok
                $stok = Stok::where('barang_id', $detail['barang_id'])->first();
                
                if ($stok) {
                    $stok->update([
                        'stok' => $stok->stok + $detail['jumlah']
                    ]);
                } else {
                    Stok::create([
                        'barang_id' => $detail['barang_id'],
                        'stok' => $detail['jumlah']
                    ]);
                }
            }
            return $pembelian;
        });
    }
}
