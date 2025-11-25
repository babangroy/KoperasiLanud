<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Notifications\Notification;
use App\Models\Anggota;
use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Toko;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use UnitEnum;

class PosKasir extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;
    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';
    protected static ?string $navigationLabel = 'Kasir';
    protected static ?string $title = 'Kasir';
    protected static ?string $slug = 'kasir-pos';
    protected string $view = 'filament.pages.pos-kasir';
    public ?string $qty_enter_pressed = null;

    public ?array $data = [];
    public ?array $savedTransactionData = null;
    public $showPrintModal = false;

    public function mount(): void
    {
        $this->form->fill([
            'anggota_id' => null,
            'selected_barang_id' => null,
            'items' => [],
            'diskon' => 0,
            'ppn' => 0,
            'metode_pembayaran' => 'tunai', // TAMBAH INI
            'bayar' => 0,
            'grand_total' => 0,
            'kembalian' => 0,
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            // ================= PILIH ANGGOTA & BARANG =================
            Grid::make()
                ->schema([
                    // Pilih Anggota
                    Section::make('Informasi Anggota')
                        ->icon(Heroicon::OutlinedUserCircle)  
                        ->schema([
                            Select::make('anggota_id')
                                ->label('Pilih Anggota')
                                ->options(
                                    Anggota::orderBy('nama', 'asc')
                                        ->get(['id', 'nrp', 'nama'])
                                        ->mapWithKeys(fn($anggota) => [
                                            $anggota->id => "{$anggota->nrp} | {$anggota->nama}"
                                        ])
                                        ->toArray()
                                )
                                ->searchable()
                                ->preload()
                                ->native(false)
                                ->live()
                                ->required()
                                ->hint('Pilih anggota untuk memulai transaksi'),
                        ])
                        ->columnSpan(2),

                    // ================= PILIH BARANG =================
                    Section::make('Pilih Barang') ->icon(Heroicon::OutlinedCube) ->schema([
                        Select::make('selected_barang_id')
                            ->label('Pilih Barang')
                            ->options(function () {
                                $subquery = DB::table('pembelian_details as pd')
                                    ->select('pd.id')
                                    ->join('pembelians as p', 'p.id', '=', 'pd.pembelian_id')
                                    ->where('pd.tersedia', '>', 0)
                                    ->orderBy('p.tgl_pembelian', 'asc');

                                return DB::table('pembelian_details as pd')
                                    ->join('barangs as b', 'b.id', '=', 'pd.barang_id')
                                    ->leftJoin('hargas as h', function($join){
                                        $join->on('h.barang_id', '=', 'pd.barang_id')
                                            ->on('h.pembelian_detail_id', '=', 'pd.id');
                                    })
                                    ->join('pembelians as p', 'p.id', '=', 'pd.pembelian_id')
                                    ->whereIn('pd.id', $subquery)
                                    ->orderBy('p.tgl_pembelian', 'asc')
                                    ->get(['pd.id as pembelian_detail_id', 'b.id as barang_id', 'b.barcode', 'b.nama', 'b.merek', 'pd.tersedia', 'h.harga'])
                                    ->mapWithKeys(function($row){
                                        $label = "{$row->barcode} | {$row->nama} - {$row->merek} | Stok: {$row->tersedia} | Harga: Rp ".number_format($row->harga,0,',','.');
                                        return [$row->barang_id => $label];
                                    })
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->live()
                            ->disabled(fn (callable $get) => empty($get('anggota_id')))
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                if ($state) {
                                    $this->tambahBarangKeCart($state, $get, $set);
                                }
                            }) 
                    ])
                    ->columnSpan(2),
                ])
                ->columns(4),

            // ================= BARIS TENGAH - DAFTAR KERANJANG (FULL WIDTH) =================
            Section::make('Keranjang')
                ->afterHeader([
                    Action::make('hapus_semua')
                        ->label('Kosongkan Keranjang')
                        ->color('danger')
                        ->icon('heroicon-o-trash')
                        ->action(function (callable $get, callable $set) {
                            $this->resetCart($set);
                        })
                        ->visible(fn (callable $get) => !empty($get('items'))),
                ])   
                ->icon(Heroicon::OutlinedShoppingBag)                             
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Nama Barang'),
                            TableColumn::make('Qty'),
                            TableColumn::make('Harga'),
                            TableColumn::make('Total'),
                        ])
                        ->schema([
                            TextInput::make('nama_barang')
                                ->readOnly()
                                ->columnSpan(3),

                            TextInput::make('qty')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, callable $get, $component) {
                                    // Log::info("=== AFTER STATE UPDATED TRIGGERED ===");
                                    $path = $component->getStatePath();
                                    $this->updateQtyManual($state, $set, $get, $path);
                                })
                                ->required()
                                ->columnSpan(1)
                                ->disabled(fn (callable $get) => empty($get('../../anggota_id'))),

                            TextInput::make('harga_jual')
                                ->numeric()
                                ->prefix('Rp')
                                ->readOnly()
                                ->columnSpan(2),

                            TextInput::make('total')
                                ->numeric()
                                ->prefix('Rp')
                                ->readOnly()
                                ->columnSpan(2),
                        ])
                        ->reorderable(false)
                        ->columns(9)
                        ->default([])
                        ->live()
                        ->afterStateUpdated(fn() => $this->updateGrandTotalManual())
                        ->addable(false),
                ])
                ->columnSpanFull(),

            // ================= BARIS BAWAH - RINGKASAN PEMBAYARAN =================
           Section::make('Ringkasan Pembayaran')
                ->icon(Heroicon::OutlinedCurrencyDollar)  
                ->schema([
                    Grid::make(4)
                        ->schema([
                            TextInput::make('subtotal')
                                ->label('Subtotal')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0)
                                ->mask(RawJs::make('$money($input)'))
                                ->stripCharacters(',')
                                ->readOnly()
                                ->columnSpan(1)
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),

                            TextInput::make('diskon')
                                ->label('Diskon')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn() => $this->updateGrandTotalManual())
                                ->columnSpan(1)
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),

                            TextInput::make('ppn')
                                ->label('PPN')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn() => $this->updateGrandTotalManual())
                                ->columnSpan(1)
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),

                            TextInput::make('grand_total')
                                ->label('Grand Total')
                                ->numeric()
                                ->prefix('Rp')
                                ->readOnly()
                                ->default(0)
                                ->columnSpan(1)
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),
                        ]),

                    // TAMBAH SELECT METODE PEMBAYARAN DI SINI
                    Select::make('metode_pembayaran')
                        ->label('Metode Pembayaran')
                        ->options([
                            'tunai' => 'Tunai',
                            'hutang' => 'Hutang'
                        ])
                        ->native(false)
                        ->required()
                        ->live()
                        ->columnSpanFull()
                        ->disabled(fn (callable $get) => empty($get('anggota_id'))),

                    Grid::make(4)
                        ->schema([
                            TextInput::make('bayar')
                                ->label('Jumlah Bayar')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $grandTotal = $this->hitungGrandTotal();
                                    $set('kembalian', max(0, $state - $grandTotal));
                                })
                                ->columnSpan(2)
                                ->visible(fn (callable $get) => $get('metode_pembayaran') === 'tunai')
                                ->required(fn (callable $get) => $get('metode_pembayaran') === 'tunai')
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),

                            TextInput::make('kembalian')
                                ->label('Kembalian')
                                ->numeric()
                                ->prefix('Rp')
                                ->readOnly()
                                ->default(0)
                                ->columnSpan(2)
                                ->visible(fn (callable $get) => $get('metode_pembayaran') === 'tunai')
                                ->disabled(fn (callable $get) => empty($get('anggota_id'))),
                        ]),

                    // Tombol Simpan Transaksi
                    Actions::make([
                        Action::make('simpan')
                            ->label('Bayar')
                            ->button()
                            ->size('lg')
                            ->color('success')
                            ->icon('heroicon-o-currency-dollar')
                            ->disabled(fn () => 
                                empty($this->data['anggota_id']) || 
                                empty($this->data['items']) ||
                                $this->isPaymentInsufficient()
                            )
                            ->action(fn() => $this->simpanTransaksi()),

                        Action::make('reset')
                            ->label('Reset Kasir')
                            ->button()
                            ->size('lg')
                            ->color('danger')
                            ->icon('heroicon-o-arrow-path')
                            ->action(function (callable $set) {
                                $this->performReset($set);
                            })
                            ->visible(fn () => !empty($this->data['items']) || !empty($this->data['anggota_id']))
                    ])
                    ->alignEnd(),
                ])
                ->columnSpanFull(),
        ];
    }

protected function getFormStatePath(): string
{
    return 'data';
}

/**
 * Hapus item dari cart dengan optimasi
 */
public function hapusItem(int $index): void
{
    $items = $this->data['items'] ?? [];
    
    if (!isset($items[$index])) {
        return;
    }
    
    // Hapus item dan reset keys
    unset($items[$index]);
    $this->data['items'] = array_values($items);
    
    $this->updateGrandTotalManual();
}

/**
 * Update qty dengan optimasi performa
 */
public function updateQtyManual($state, callable $set, callable $get, string $path): void
{
    if (!preg_match('/data\.items\.(\d+)\.qty/', $path, $matches)) {
        Log::error("Cannot extract index from path: {$path}");
        return;
    }
    
    $index = (int) $matches[1];
    $items = $this->data['items'] ?? [];
    
    if (!isset($items[$index])) return;

    $state = max(1, (int) $state);
    $pembelianDetailId = $items[$index]['pembelian_detail_id'];

    $stokBarang = DB::table('pembelian_details')
        ->where('id', $pembelianDetailId)
        ->value('tersedia');

    if ($stokBarang === null) {
        Notification::make()->title('Barang tidak ditemukan')->danger()->send();
        return;
    }

    if ($state > $stokBarang) {
        Notification::make()
            ->title('Stok tidak mencukupi')
            ->body("Stok {$items[$index]['nama_barang']} hanya {$stokBarang}")
            ->danger()
            ->send();
        return;
    }

    $items[$index]['qty'] = $state;
    $items[$index]['total'] = $state * $items[$index]['harga_jual'];
    $this->data['items'] = $items;
    $this->updateGrandTotalManual();
}


/**
 * Reset cart dengan optimasi
 */
public function resetCart(): void
{
    $this->data = array_merge($this->data, [
        'items' => [],
        'selected_barang_id' => null,
        'diskon' => 0,
        'ppn' => 0,
        'bayar' => 0,
        'grand_total' => 0,
        'kembalian' => 0,
    ]);
    
    $this->updateGrandTotalManual();
}

/**
 * Tambah barang ke cart dengan optimasi query
 */
private function tambahBarangKeCart($barangId, callable $get, callable $set): void
{
    // Ambil batch barang FIFO
    $pembelianDetail = DB::table('pembelian_details as pd')
        ->join('barangs as b', 'b.id', '=', 'pd.barang_id')
        ->leftJoin('hargas as h', function($join){
            $join->on('h.barang_id', '=', 'pd.barang_id')
                 ->on('h.pembelian_detail_id', '=', 'pd.id');
        })
        ->join('pembelians as p', 'p.id', '=', 'pd.pembelian_id')
        ->where('pd.barang_id', $barangId)
        ->where('pd.tersedia', '>', 0)
        ->orderBy('p.tgl_pembelian', 'asc')
        ->select('pd.id as pembelian_detail_id','b.id as barang_id','b.nama','b.merek','pd.tersedia','h.harga')
        ->first();

    if (!$pembelianDetail) {
        Notification::make()
            ->title('Stok habis')
            ->body('Barang sudah tidak tersedia')
            ->danger()
            ->send();
        return;
    }

    $items = $get('items') ?? [];
    $existingIndex = $this->cariBarangDiCart($barangId, $items);

    $stokTersedia = $pembelianDetail->tersedia;

    if ($existingIndex !== false) {
        $newQty = $items[$existingIndex]['qty'] + 1;

        if ($newQty > $stokTersedia) {
            Notification::make()
                ->title('Stok tidak mencukupi')
                ->body("Stok {$pembelianDetail->nama} hanya {$stokTersedia}")
                ->danger()
                ->send();
            return;
        }

        $items[$existingIndex]['qty'] = $newQty;
        $items[$existingIndex]['total'] = $newQty * $items[$existingIndex]['harga_jual'];
        $items[$existingIndex]['pembelian_detail_id'] = $pembelianDetail->pembelian_detail_id; // simpan ref batch
    } else {
        $items[] = [
            'barang_id' => $pembelianDetail->barang_id,
            'nama_barang' => $pembelianDetail->nama.' - '.$pembelianDetail->merek,
            'qty' => 1,
            'harga_jual' => $pembelianDetail->harga,
            'total' => $pembelianDetail->harga,
            'pembelian_detail_id' => $pembelianDetail->pembelian_detail_id, // simpan ref batch
        ];
    }

    $set('items', $items);
    $set('selected_barang_id', null);
    $this->updateGrandTotalManual();
}


/**
 * Cari barang di cart dengan optimasi
 */
private function cariBarangDiCart($barangId, $items): int|false
{
    foreach ($items as $index => $item) {
        if ($item['barang_id'] == $barangId) {
            return $index;
        }
    }
    return false;
}

/**
 * Validasi pembayaran berdasarkan metode
 */
private function isPaymentInsufficient(): bool
{
    $metodePembayaran = $this->data['metode_pembayaran'] ?? 'tunai';
    $grandTotal = $this->hitungGrandTotal();
    
    if ($metodePembayaran === 'tunai') {
        return ($this->data['bayar'] ?? 0) < $grandTotal;
    }
    
    // Untuk hutang, tidak perlu validasi jumlah bayar
    return false;
}
/**
 * Hitung subtotal dengan optimasi
 */
private function hitungSubTotal(): float
{
    return collect($this->data['items'] ?? [])
        ->sum('total');
}

/**
 * Hitung grand total dengan optimasi
 */
private function hitungGrandTotal(): float
{
    $subtotal = $this->hitungSubTotal();
    $diskon = max(0, floatval($this->data['diskon'] ?? 0));
    $ppn = max(0, floatval($this->data['ppn'] ?? 0));

    return ($subtotal - $diskon) + $ppn;
}

/**
 * Update grand total dengan optimasi
 */
public function updateGrandTotalManual(): void
{
    $grandTotal = $this->hitungGrandTotal();
    $subtotal = $this->hitungSubTotal();
    $metodePembayaran = $this->data['metode_pembayaran'] ?? 'tunai';
    
    $this->data['grand_total'] = $grandTotal;
    $this->data['subtotal'] = $subtotal;
    
    // Update kembalian hanya untuk metode tunai
    if ($metodePembayaran === 'tunai') {
        $bayar = $this->data['bayar'] ?? 0;
        $this->data['kembalian'] = max(0, $bayar - $grandTotal);
    } else {
        // Reset bayar dan kembalian untuk metode hutang
        $this->data['bayar'] = 0;
        $this->data['kembalian'] = 0;
    }
}

/**
 * Simpan transaksi dengan optimasi query dan validation
 */
public function simpanTransaksi(): void
{
    $data = $this->data;
    $items = $data['items'] ?? [];
    $metodePembayaran = $data['metode_pembayaran'] ?? 'tunai';

    // Validasi dasar
    if (empty($data['anggota_id'])) {
        Notification::make()
            ->title('Pilih anggota terlebih dahulu.')
            ->danger()
            ->send();
        return;
    }

    if (empty($items)) {
        Notification::make()
            ->title('Keranjang masih kosong.')
            ->danger()
            ->send();
        return;
    }

    $grandTotal = $this->hitungGrandTotal();
    
    // Validasi pembayaran berdasarkan metode
    if ($metodePembayaran === 'tunai') {
        if (($data['bayar'] ?? 0) < $grandTotal) {
            Notification::make()
                ->title('Pembayaran kurang')
                ->body("Jumlah bayar Rp " . number_format($data['bayar'] ?? 0, 0, ',', '.') . " kurang dari grand total Rp " . number_format($grandTotal, 0, ',', '.'))
                ->danger()
                ->send();
            return;
        }
    }

    // Preload semua barang sekaligus untuk validasi stok
    $barangIds = collect($items)->pluck('barang_id')->unique()->toArray();
    $barangs = Barang::whereIn('id', $barangIds)
        ->get(['id', 'nama', 'stok'])
        ->keyBy('id');

    // Validasi stok dengan data yang sudah di-load
    foreach ($items as $item) {
        if (!isset($item['barang_id'], $item['qty'])) {
            Notification::make()
                ->title('Data barang tidak valid')
                ->danger()
                ->send();
            return;
        }

        $barang = $barangs[$item['barang_id']] ?? null;
        if (!$barang) {
            Notification::make()
                ->title('Barang tidak ditemukan')
                ->body("Barang dengan ID {$item['barang_id']} tidak ditemukan")
                ->danger()
                ->send();
            return;
        }

        if ($barang->stok < $item['qty']) {
            Notification::make()
                ->title('Stok tidak mencukupi')
                ->body("Stok {$barang->nama} hanya {$barang->stok}, tidak cukup untuk {$item['qty']}")
                ->danger()
                ->send();
            return;
        }
    }

    // Simpan transaksi dengan bulk operations
    $penjualan = null;
        DB::transaction(function () use ($data, $items, $grandTotal, &$penjualan) {
            $penjualan = Penjualan::create([
                'nomor_nota' => Penjualan::generateNomorNota(),
                'anggota_id' => $data['anggota_id'],
                'tanggal' => now(),
                'total' => $data['subtotal'] ?? 0, 
                'diskon' => $data['diskon'] ?? 0,
                'ppn' => $data['ppn'] ?? 0,
                'grand_total' => $grandTotal,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status_pembayaran' => $data['metode_pembayaran'] === 'tunai' ? 'lunas' : 'hutang',
                'user_id' => Auth::id(),
            ]);

            $penjualanDetails = [];
            foreach ($items as $item) {
                $penjualanDetails[] = [
                    'penjualan_id' => $penjualan->id,
                    'barang_id' => $item['barang_id'],
                    'qty' => $item['qty'],
                    'harga' => $item['harga_jual'],
                    'subtotal' => $item['total'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Update stok pembelian_detail
                DB::table('pembelian_details')
                    ->where('id', $item['pembelian_detail_id'])
                    ->decrement('tersedia', $item['qty']);
            }

            PenjualanDetail::insert($penjualanDetails);
    });

    // Simpan data untuk print
    $this->savedTransactionData = [
        'penjualan' => $penjualan,
        'items' => $items,
        'diskon' => $data['diskon'] ?? 0,
        'ppn' => $data['ppn'] ?? 0,
        'grand_total' => $grandTotal,
        'bayar' => $data['bayar'] ?? 0,
        'kembalian' => $data['kembalian'] ?? 0,
        'metode_pembayaran' => $metodePembayaran,
    ];

    $message = $metodePembayaran === 'tunai' ? 'Transaksi tunai berhasil disimpan!' : 'Transaksi hutang berhasil disimpan!';
    
    Notification::make()
        ->title($message)
        ->success()
        ->send();
        
    $this->printStrukSetelahSimpan();
}

/**
 * Reset form dengan konfirmasi
 */
public function resetForm(): void
{
    $this->dispatch(
        'confirm-reset',
        message: 'Yakin ingin mereset form? Semua data transaksi akan hilang.',
        onConfirmed: 'performReset'
    );
}

/**
 * Eksekusi reset setelah konfirmasi
 */
public function performReset(): void
{
    $resetData = [
        'anggota_id' => null,
        'selected_barang_id' => null,
        'items' => [],
        'diskon' => 0,
        'ppn' => 0,
        'metode_pembayaran' => 'tunai', // TAMBAH INI
        'bayar' => 0,
        'grand_total' => 0,
        'kembalian' => 0,
    ];

    $this->form->fill($resetData);
    $this->data = $resetData;

    Notification::make()
        ->title('Kasir berhasil direset')
        ->body('Semua data transaksi telah dikosongkan')
        ->success()
        ->send();
}

/**
 * Print struk dengan optimasi query
 */
public function printStrukSetelahSimpan(): void
{
    if (!$this->savedTransactionData) {
        Notification::make()
            ->title('Tidak ada data transaksi untuk dicetak')
            ->warning()
            ->send();
        return;
    }

    // Preload data toko dan anggota sekaligus
    $toko = Toko::first();
    if (!$toko) {
        Notification::make()
            ->title('Data toko belum diatur')
            ->warning()
            ->send();
        return;
    }

    $anggota = Anggota::find($this->savedTransactionData['penjualan']->anggota_id);
    $tanggal = $this->savedTransactionData['penjualan']->tanggal;
    
    if (is_string($tanggal)) {
        $tanggal = Carbon::parse($tanggal);
    }

    session([
        'strukData' => [
            'toko' => $toko,
            'anggota' => $anggota,
            'items' => $this->savedTransactionData['items'] ?? [],
            'diskon' => $this->savedTransactionData['diskon'] ?? 0,
            'ppn' => $this->savedTransactionData['ppn'] ?? 0,
            'grand_total' => $this->savedTransactionData['grand_total'] ?? 0,
            'bayar' => $this->savedTransactionData['bayar'] ?? 0,
            'kembalian' => $this->savedTransactionData['kembalian'] ?? 0,
            'metode_pembayaran' => $this->savedTransactionData['metode_pembayaran'] ?? 'tunai', // TAMBAH INI
            'tanggal' => $tanggal->format('d/m/Y H:i:s'),
            'kasir' => Auth::user()->name,
            'nomor_nota' => $this->savedTransactionData['penjualan']->nomor_nota,
        ]
    ]);

    $printUrl = route('print.struk-thermal');

    $this->js(<<<JS
        window.open('{$printUrl}', '_blank', 'width=400,height=600');
    JS);

    $this->resetFormSetelahPrint();
}

/**
 * Reset form setelah print
 */
public function resetFormSetelahPrint(): void
{
    $resetData = [
        'anggota_id' => null,
        'selected_barang_id' => null,
        'items' => [],
        'diskon' => 0,
        'ppn' => 0,
        'metode_pembayaran' => 'tunai', // TAMBAH INI
        'bayar' => 0,
        'grand_total' => 0,
        'kembalian' => 0,
    ];

    $this->form->fill($resetData);
    $this->data = $resetData;
    $this->savedTransactionData = null;
}

/**
 * Skip print dan reset form
 */
public function skipPrint(): void
{
    $this->resetFormSetelahPrint();
    
    Notification::make()
        ->title('Form telah direset')
        ->success()
        ->send();
}
}