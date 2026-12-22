<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PenarikanSaldoResource;
use App\Models\PenarikanSaldo;
use App\Models\Setoran;
use App\Models\User;
use App\Support\Format;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $bulanIni  = [now()->startOfMonth(), now()];
        $lastStart = now()->subMonthNoOverflow()->startOfMonth();
        $bulanLalu = [$lastStart, $lastStart->copy()->endOfMonth()];

        $nasabahAktif = User::where('role', 'nasabah')
            ->where(fn ($q) => $q->where('aktif', true)->orWhere('status_akun', 'aktif'))
            ->count();
        $nasabahBaruIni = User::where('role', 'nasabah')->whereBetween('created_at', $bulanIni)->count();
        $nasabahBaruLalu = User::where('role', 'nasabah')->whereBetween('created_at', $bulanLalu)->count();
        $trendNasabah = Format::trend($nasabahBaruIni, $nasabahBaruLalu);

        $trx = fn (array $r) => Setoran::whereBetween('created_at', $r);
        $selesai = fn (array $r) => $trx($r)->where('status', 'SELESAI');

        $trxBulanIni = $trx($bulanIni)->count();
        $trxBulanLalu = $trx($bulanLalu)->count();
        $trendTrx = Format::trend($trxBulanIni, $trxBulanLalu);

        $totalBerat = (float) Setoran::where('status', 'SELESAI')->sum('total_kg');
        $beratBulanIni = (float) $selesai($bulanIni)->sum('total_kg');
        $beratBulanLalu = (float) $selesai($bulanLalu)->sum('total_kg');
        $trendBerat = Format::trend($beratBulanIni, $beratBulanLalu);

        $pendingTukarSaldo = Schema::hasTable('tukar_saldo')
            ? DB::table('tukar_saldo')->whereIn('status', ['MENUNGGU', 'DIPROSES'])->count()
            : 0;
        $pendingLegacy = Schema::hasTable('penarikan_saldo')
            ? PenarikanSaldo::where('status', 'pending')->count()
            : 0;
        $pending = $pendingTukarSaldo + $pendingLegacy;

        return [
            Stat::make('Total Nasabah', number_format($nasabahAktif, 0, ',', '.'))
                ->description($trendNasabah ? ($trendNasabah['up'] ? "↗ +{$trendNasabah['label']}" : "↘ -{$trendNasabah['label']}") : 'Pengguna aktif')
                ->descriptionIcon($trendNasabah ? ($trendNasabah['up'] ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down') : 'heroicon-m-user-group')
                ->color($trendNasabah ? ($trendNasabah['up'] ? 'success' : 'danger') : 'success'),

            Stat::make('Transaksi Bulan Ini', number_format($trxBulanIni, 0, ',', '.'))
                ->description($trendTrx ? ($trendTrx['up'] ? "↗ +{$trendTrx['label']}" : "↘ -{$trendTrx['label']}") : 'Total setoran')
                ->descriptionIcon($trendTrx ? ($trendTrx['up'] ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down') : 'heroicon-m-arrow-path-rounded-square')
                ->color('primary'),

            Stat::make('Sampah Terkumpul', Format::berat($totalBerat))
                ->description($trendBerat ? ($trendBerat['up'] ? "↗ +{$trendBerat['label']}" : "↘ -{$trendBerat['label']}") : 'Setoran selesai')
                ->descriptionIcon($trendBerat ? ($trendBerat['up'] ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down') : 'heroicon-m-scale')
                ->color('success'),

            Stat::make('Penarikan Pending', number_format($pending, 0, ',', '.'))
                ->description($pending > 0 ? 'Perlu tindakan' : 'Semua diproses')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($pending > 0 ? 'warning' : 'gray')
                ->url(PenarikanSaldoResource::getUrl()),
        ];
    }
}
