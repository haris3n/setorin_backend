<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'proyek3';

    public function up(): void
    {
        $db = DB::connection('proyek3');
        foreach ([
            'Emberan'=>2000, 'Kaleng'=>2000, 'Jerigen'=>2000, 'Duplex'=>500,
            'Le Mineral'=>1000, 'Kardus'=>1700, 'Kertas HVS'=>1500, 'Buku'=>1000,
            'Botol Bersih'=>4000, 'Tutup Botol'=>2500, 'Ringe Gelas Plastik'=>2000,
            'Minyak Jelantah Bersih'=>6000, 'Minyak Jelantah Endapan'=>2500,
        ] as $name=>$price) {
            $db->table('jenis_sampah')->where('nama',$name)->update(['harga_jual'=>$price,'updated_at'=>now()]);
        }
        foreach (['Minyak Jelantah Bersih'=>4000,'Minyak Jelantah Endapan'=>1500] as $name=>$buy) {
            $db->table('jenis_sampah')->where('nama',$name)->update(['satuan'=>'kg','harga_beli'=>$buy,'updated_at'=>now()]);
        }
        // Kaca awaits explicit mapping confirmation. Never rewrite historical details.
    }

    public function down(): void
    {
        throw new RuntimeException('Price changes require a forward migration; historical snapshots must be preserved.');
    }
};
