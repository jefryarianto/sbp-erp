<?php

namespace Tests\Unit;

use App\Services\ProjectActionPlanService;
use Tests\TestCase;

class ProjectActionPlanServiceTest extends TestCase
{
    public function test_it_generates_schedule_cost_and_escalation_actions_based_on_signals(): void
    {
        $service = new ProjectActionPlanService();

        $result = $service->generate([
            'spi' => 0.70,
            'cpi' => 0.75,
            'progress_percent' => 5,
            'status' => 'in_progress',
            'actual_cost' => 0,
            'risk_level' => 'critical',
        ]);

        $this->assertArrayHasKey('week_1', $result);
        $this->assertArrayHasKey('week_2', $result);
        $this->assertArrayHasKey('week_3', $result);

        $this->assertNotEmpty($result['week_1']);
        $this->assertNotEmpty($result['week_2']);
        $this->assertNotEmpty($result['week_3']);

        $this->assertContains(
            'Susun schedule recovery plan detail dan tetapkan jalur kritis mingguan.',
            $result['week_1'],
        );
        $this->assertContains(
            'Lakukan review biaya deviasi tertinggi dan kunci persetujuan biaya non-prioritas.',
            $result['week_1'],
        );
        $this->assertContains(
            'Perbaiki disiplin pencatatan biaya aktual dan validasi bukti transaksi harian.',
            $result['week_1'],
        );
        $this->assertContains(
            'Tambah kapasitas tim pada aktivitas kritis dan monitor penyelesaian harian.',
            $result['week_2'],
        );
        $this->assertContains(
            'Implementasikan kontrol biaya mingguan berbasis paket kerja utama.',
            $result['week_2'],
        );
        $this->assertContains(
            'Audit dampak intervensi dan putuskan langkah korektif lanjutan tingkat manajemen.',
            $result['week_3'],
        );

        $this->assertLessThanOrEqual(3, count($result['week_1']));
        $this->assertLessThanOrEqual(3, count($result['week_2']));
        $this->assertLessThanOrEqual(3, count($result['week_3']));
    }

    public function test_it_returns_default_action_plan_when_signals_are_healthy(): void
    {
        $service = new ProjectActionPlanService();

        $result = $service->generate([
            'spi' => 1.02,
            'cpi' => 1.05,
            'progress_percent' => 60,
            'status' => 'in_progress',
            'actual_cost' => 1000,
            'risk_level' => 'low',
        ]);

        $this->assertSame(
            ['Pertahankan ritme eksekusi saat ini dan monitor KPI utama setiap minggu.'],
            $result['week_1'],
        );
        $this->assertSame(
            ['Lakukan evaluasi stabilitas jadwal dan biaya untuk memastikan tren tetap sehat.'],
            $result['week_2'],
        );
        $this->assertSame(
            ['Standarkan pembelajaran proyek menjadi praktik terbaik untuk replikasi portfolio.'],
            $result['week_3'],
        );
    }
}
