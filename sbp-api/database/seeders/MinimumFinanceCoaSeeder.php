<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MinimumFinanceCoaSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            [
                'code' => '5101',
                'name' => 'Beban Material Proyek',
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
            ],
            [
                'code' => '5102',
                'name' => 'Beban Tenaga Kerja',
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
            ],
            [
                'code' => '5103',
                'name' => 'Beban Peralatan',
                'type' => 'expense',
                'normal_balance' => 'debit',
                'level' => 2,
            ],
            [
                'code' => '2102',
                'name' => 'Hutang Borongan',
                'type' => 'liability',
                'normal_balance' => 'credit',
                'level' => 2,
            ],
            [
                'code' => '1202',
                'name' => 'Persediaan Proyek',
                'type' => 'asset',
                'normal_balance' => 'debit',
                'level' => 2,
            ],
            [
                'code' => '2191',
                'name' => 'Alokasi Peralatan',
                'type' => 'liability',
                'normal_balance' => 'credit',
                'level' => 2,
            ],
        ];

        foreach ($accounts as $account) {
            $existingId = DB::table('coa')->where('code', $account['code'])->value('id');

            DB::table('coa')->updateOrInsert(
                ['code' => $account['code']],
                [
                    'id' => $existingId ?? (string) Str::uuid(),
                    'name' => $account['name'],
                    'parent_id' => null,
                    'type' => $account['type'],
                    'normal_balance' => $account['normal_balance'],
                    'level' => $account['level'],
                    'is_active' => true,
                ],
            );
        }
    }
}
