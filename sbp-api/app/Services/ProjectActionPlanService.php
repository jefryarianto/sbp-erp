<?php

namespace App\Services;

class ProjectActionPlanService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{week_1:array<int,string>,week_2:array<int,string>,week_3:array<int,string>}
     */
    public function generate(array $input): array
    {
        $spi = $this->toFloat($input['spi'] ?? 0.0);
        $cpi = $this->toNullableFloat($input['cpi'] ?? null);
        $progressPercent = $this->toFloat($input['progress_percent'] ?? 0.0);
        $status = strtolower((string) ($input['status'] ?? 'not_started'));
        $actualCost = $this->toFloat($input['actual_cost'] ?? 0.0);
        $riskLevel = strtolower((string) ($input['risk_level'] ?? 'low'));

        $week1 = [];
        $week2 = [];
        $week3 = [];

        if ($spi < 0.8) {
            $week1[] = 'Susun schedule recovery plan detail dan tetapkan jalur kritis mingguan.';
            $week2[] = 'Tambah kapasitas tim pada aktivitas kritis dan monitor penyelesaian harian.';
        }

        if ($cpi !== null && $cpi < 0.8) {
            $week1[] = 'Lakukan review biaya deviasi tertinggi dan kunci persetujuan biaya non-prioritas.';
            $week2[] = 'Implementasikan kontrol biaya mingguan berbasis paket kerja utama.';
        }

        if ($actualCost <= 0.0) {
            $week1[] = 'Perbaiki disiplin pencatatan biaya aktual dan validasi bukti transaksi harian.';
        }

        if ($progressPercent < 10.0 && in_array($status, ['active', 'in_progress'], true)) {
            $week1[] = 'Identifikasi blocker eksekusi dan tetapkan owner untuk penyelesaian cepat.';
            $week2[] = 'Lakukan clearing blocker prioritas dan percepat pekerjaan awal lapangan.';
        }

        if ($riskLevel === 'critical') {
            $week1[] = 'Eskalasi ke steering committee untuk persetujuan intervensi lintas fungsi.';
            $week3[] = 'Audit dampak intervensi dan putuskan langkah korektif lanjutan tingkat manajemen.';
        }

        if ($status === 'not_started') {
            $week1[] = 'Aktifkan mobilisasi proyek, finalisasi PIC, dan kunci target kick-off eksekusi.';
        }

        if ($week1 === []) {
            $week1[] = 'Pertahankan ritme eksekusi saat ini dan monitor KPI utama setiap minggu.';
        }

        if ($week2 === []) {
            $week2[] = 'Lakukan evaluasi stabilitas jadwal dan biaya untuk memastikan tren tetap sehat.';
        }

        if ($week3 === []) {
            $week3[] = 'Standarkan pembelajaran proyek menjadi praktik terbaik untuk replikasi portfolio.';
        }

        return [
            'week_1' => array_values(array_slice(array_unique($week1), 0, 3)),
            'week_2' => array_values(array_slice(array_unique($week2), 0, 3)),
            'week_3' => array_values(array_slice(array_unique($week3), 0, 3)),
        ];
    }

    private function toFloat(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function toNullableFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
