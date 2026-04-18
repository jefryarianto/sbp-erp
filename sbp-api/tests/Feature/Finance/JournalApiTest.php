<?php

namespace Tests\Feature\Finance;

use App\Domain\Finance\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class JournalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_journals_returns_paginated_data(): void
    {
        [$projectId] = $this->seedMasterData();

        $entry = $this->createJournalEntry([
            'journal_code' => 'JRNL-0001',
            'journal_date' => '2026-04-12',
            'source' => 'auto',
            'posted' => false,
        ]);

        $this->addLine($entry->id, $projectId, 50000, 0, 'Debit line');
        $this->addLine($entry->id, $projectId, 0, 50000, 'Credit line');

        $response = $this->getJson('/api/journals');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'journal_code',
                        'journal_date',
                        'description',
                        'reference_type',
                        'reference_id',
                        'source',
                        'posted',
                        'fiscal_month',
                        'fiscal_year',
                        'total_debit',
                        'total_credit',
                    ],
                ],
                'links',
                'meta',
            ])
            ->assertJsonPath('data.0.id', $entry->id);
    }

    public function test_show_journal_returns_lines(): void
    {
        [$projectId, $coaId] = $this->seedMasterData();

        $entry = $this->createJournalEntry([
            'journal_code' => 'JRNL-0002',
            'journal_date' => '2026-04-12',
            'source' => 'manual',
            'posted' => true,
        ]);

        $this->addLine($entry->id, $projectId, 120000, 0, 'Line debit', $coaId);
        $this->addLine($entry->id, $projectId, 0, 120000, 'Line credit', $coaId);

        $response = $this->getJson("/api/journals/{$entry->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $entry->id)
            ->assertJsonCount(2, 'data.lines')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'journal_code',
                    'total_debit',
                    'total_credit',
                    'lines' => [
                        [
                            'id',
                            'coa_id',
                            'dr_amount',
                            'cr_amount',
                            'project_id',
                            'quarry_id',
                            'description',
                            'project',
                            'coa',
                        ],
                    ],
                ],
            ]);
    }

    public function test_index_sorted_newest_first(): void
    {
        [$projectId] = $this->seedMasterData();

        $older = $this->createJournalEntry([
            'journal_code' => 'JRNL-0003',
            'journal_date' => '2026-04-10',
            'source' => 'auto',
            'posted' => false,
        ]);
        $newer = $this->createJournalEntry([
            'journal_code' => 'JRNL-0004',
            'journal_date' => '2026-04-12',
            'source' => 'auto',
            'posted' => false,
        ]);

        $this->addLine($older->id, $projectId, 1000, 0, 'Old debit');
        $this->addLine($older->id, $projectId, 0, 1000, 'Old credit');
        $this->addLine($newer->id, $projectId, 2000, 0, 'New debit');
        $this->addLine($newer->id, $projectId, 0, 2000, 'New credit');

        $response = $this->getJson('/api/journals');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_index_filter_posted_works(): void
    {
        [$projectId] = $this->seedMasterData();

        $postedEntry = $this->createJournalEntry([
            'journal_code' => 'JRNL-0005',
            'journal_date' => '2026-04-12',
            'source' => 'manual',
            'posted' => true,
        ]);
        $unpostedEntry = $this->createJournalEntry([
            'journal_code' => 'JRNL-0006',
            'journal_date' => '2026-04-11',
            'source' => 'manual',
            'posted' => false,
        ]);

        $this->addLine($postedEntry->id, $projectId, 3000, 0, 'Posted debit');
        $this->addLine($postedEntry->id, $projectId, 0, 3000, 'Posted credit');
        $this->addLine($unpostedEntry->id, $projectId, 4000, 0, 'Unposted debit');
        $this->addLine($unpostedEntry->id, $projectId, 0, 4000, 'Unposted credit');

        $response = $this->getJson('/api/journals?posted=true');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $postedEntry->id);
    }

    /**
     * @return array{string, string}
     */
    private function seedMasterData(): array
    {
        $user = User::query()->create([
            'name' => 'Finance API Tester',
            'email' => 'finance-api@example.com',
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();
        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => 'Project Finance API',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $coaId = (string) Str::uuid();
        DB::table('coa')->insert([
            'id' => $coaId,
            'code' => '5101',
            'name' => 'Beban Material',
            'parent_id' => null,
            'type' => 'expense',
            'normal_balance' => 'debit',
            'level' => 1,
            'is_active' => true,
        ]);

        return [$projectId, $coaId];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createJournalEntry(array $overrides = []): JournalEntry
    {
        return JournalEntry::query()->create(array_merge([
            'journal_code' => 'JRNL-DEFAULT',
            'journal_date' => '2026-04-12',
            'description' => 'Journal test entry',
            'reference_type' => 'daily_report',
            'reference_id' => (string) Str::uuid(),
            'source' => 'auto',
            'posted' => false,
            'fiscal_month' => 4,
            'fiscal_year' => 2026,
        ], $overrides));
    }

    private function addLine(
        string $journalEntryId,
        string $projectId,
        float $debit,
        float $credit,
        string $description,
        ?string $coaId = null,
    ): void {
        DB::table('journal_lines')->insert([
            'id' => (string) Str::uuid(),
            'journal_entry_id' => $journalEntryId,
            'coa_id' => $coaId ?? DB::table('coa')->value('id'),
            'dr_amount' => $debit,
            'cr_amount' => $credit,
            'project_id' => $projectId,
            'quarry_id' => null,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
