<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Models\TransaksiPenyetoran;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Symfony\Component\HttpFoundation\Response;

class ReceiptController extends Controller
{
    public function depositThermal(TransaksiPenyetoran $transaction, int $width): Response
    {
        $this->authorizeAdmin();
        abort_unless($transaction->status === 'selesai', 404);

        return response()->view('admin.receipts.thermal', [
            'receipt' => $this->depositData($transaction),
            'paperWidthMm' => $this->paperWidth($width),
            'logoDataUri' => $this->logoDataUri(),
        ]);
    }

    public function depositPdf(TransaksiPenyetoran $transaction): Response
    {
        $this->authorizeAdmin();
        abort_unless($transaction->status === 'selesai', 404);

        return $this->pdfResponse(
            $this->depositData($transaction),
            "nota-setoran-{$transaction->getKey()}.pdf",
        );
    }

    public function withdrawalThermal(PenarikanSaldo $withdrawal, int $width): Response
    {
        $this->authorizeAdmin();
        abort_unless($withdrawal->status === 'disetujui', 404);

        return response()->view('admin.receipts.thermal', [
            'receipt' => $this->withdrawalData($withdrawal),
            'paperWidthMm' => $this->paperWidth($width),
            'logoDataUri' => $this->logoDataUri(),
        ]);
    }

    public function withdrawalPdf(PenarikanSaldo $withdrawal): Response
    {
        $this->authorizeAdmin();
        abort_unless($withdrawal->status === 'disetujui', 404);

        return $this->pdfResponse(
            $this->withdrawalData($withdrawal),
            "nota-penarikan-{$withdrawal->getKey()}.pdf",
        );
    }

    private function authorizeAdmin(): void
    {
        $panel = Filament::getPanel('admin');

        abort_unless(
            auth('web')->user()?->canAccessPanel($panel),
            403,
        );
    }

    private function paperWidth(int $width): int
    {
        abort_unless(in_array($width, [58, 80], true), 404);

        return $width;
    }

    private function depositData(TransaksiPenyetoran $transaction): array
    {
        $transaction->loadMissing([
            'nasabah.pengguna',
            'petugas.pengguna',
            'detail.hargaSampah',
        ]);

        return [
            'type' => 'setoran',
            'title' => 'Bukti Setoran Sampah',
            'number' => sprintf('SETOR-%06d', $transaction->getKey()),
            'date' => Carbon::parse($transaction->tgl_setor)->format('d/m/Y H:i'),
            'customer' => $transaction->nasabah?->pengguna?->nama ?? '-',
            'phone' => $transaction->nasabah?->pengguna?->no_telepon ?? '-',
            'address' => $transaction->nasabah?->pengguna?->alamat ?? '-',
            'officer' => $transaction->petugas?->pengguna?->nama ?? '-',
            'status' => 'Selesai',
            'items' => $transaction->detail->map(fn ($detail) => [
                'name' => $detail->hargaSampah?->jenis_sampah ?? 'Jenis sampah',
                'weight' => (float) $detail->berat_kg,
                'unit_price' => $detail->berat_kg > 0
                    ? (float) $detail->subtotal / (float) $detail->berat_kg
                    : 0,
                'subtotal' => (float) $detail->subtotal,
            ])->all(),
            'total_weight' => (float) $transaction->total_berat_kg,
            'amount' => (float) $transaction->detail->sum('subtotal'),
        ];
    }

    private function withdrawalData(PenarikanSaldo $withdrawal): array
    {
        $withdrawal->loadMissing('pengguna');

        return [
            'type' => 'penarikan',
            'title' => 'Bukti Persetujuan Tukar Saldo',
            'number' => sprintf('TARIK-%06d', $withdrawal->getKey()),
            'date' => Carbon::parse($withdrawal->updated_at ?? $withdrawal->tgl_penarikan)
                ->format('d/m/Y H:i'),
            'customer' => $withdrawal->pengguna?->nama ?? '-',
            'phone' => $withdrawal->pengguna?->no_telepon ?? '-',
            'destination_type' => $withdrawal->metode_bayar,
            'destination_number' => $this->maskAccountNumber($withdrawal->no_rekening),
            'status' => 'Disetujui',
            'amount' => (float) $withdrawal->jumlah_tarik,
        ];
    }

    private function maskAccountNumber(string $accountNumber): string
    {
        $visibleDigits = mb_substr($accountNumber, -4);
        $maskedLength = max(mb_strlen($accountNumber) - mb_strlen($visibleDigits), 0);

        return str_repeat('*', $maskedLength).$visibleDigits;
    }

    private function logoDataUri(): string
    {
        $logoPath = public_path('images/logo.png');

        abort_unless(is_file($logoPath), 500, 'Logo Rumah Hijau tidak ditemukan.');

        return 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath));
    }

    private function pdfLogoDataUri(): string
    {
        $logoPath = public_path('images/logo-receipt.jpg');

        abort_unless(is_file($logoPath), 500, 'Logo PDF Rumah Hijau tidak ditemukan.');

        return 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath));
    }

    private function pdfResponse(array $receipt, string $filename): Response
    {
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Setor.in');
        $pdf->SetTitle($receipt['title'].' - '.$receipt['number']);
        $pdf->SetMargins(22, 28, 22);
        $pdf->SetAutoPageBreak(true, 28);
        $pdf->AddPage();
        $pdf->writeHTML(view('admin.receipts.pdf', [
            'receipt' => $receipt,
            'logoDataUri' => $this->pdfLogoDataUri(),
        ])->render(), true, false, true, false, '');

        return response($pdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
