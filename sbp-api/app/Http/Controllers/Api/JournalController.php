<?php

namespace App\Http\Controllers\Api;

use App\Domain\Finance\Models\JournalEntry;
use App\Http\Controllers\Controller;
use App\Http\Resources\JournalEntryCollection;
use App\Http\Resources\JournalEntryResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class JournalController extends Controller
{
    public function index(Request $request): JournalEntryCollection
    {
        $postedFilter = filter_var($request->query('posted'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $query = JournalEntry::query()
            ->select([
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
                'created_at',
            ])
            ->withSum('lines as total_debit', 'dr_amount')
            ->withSum('lines as total_credit', 'cr_amount')
            ->when($request->filled('project_id'), function ($q) use ($request): void {
                $q->whereHas('lines', function ($lineQ) use ($request): void {
                    $lineQ->where('project_id', $request->string('project_id')->toString());
                });
            })
            ->when($request->filled('source'), function ($q) use ($request): void {
                $q->where('source', $request->string('source')->toString());
            })
            ->when($request->filled('posted') && $postedFilter !== null, function ($q) use ($postedFilter): void {
                $q->where('posted', $postedFilter);
            })
            ->when($request->filled('reference_type'), function ($q) use ($request): void {
                $q->where('reference_type', $request->string('reference_type')->toString());
            })
            ->orderByDesc('journal_date')
            ->orderByDesc('created_at');

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return new JournalEntryCollection($query->paginate($perPage));
    }

    public function show(JournalEntry $journalEntry): JournalEntryResource
    {
        $journalEntry->load([
            'lines.project',
            'lines.coa',
        ]);

        if (Schema::hasTable('quarries')) {
            $journalEntry->load('lines.quarry');
        }

        return new JournalEntryResource($journalEntry);
    }
}
