<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'journal_code' => $this->journal_code,
            'journal_date' => $this->journal_date?->toDateString(),
            'description' => $this->description,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'source' => $this->source,
            'posted' => (bool) $this->posted,
            'fiscal_month' => $this->fiscal_month,
            'fiscal_year' => $this->fiscal_year,
            'total_debit' => $this->total_debit ?? $this->lines?->sum('dr_amount'),
            'total_credit' => $this->total_credit ?? $this->lines?->sum('cr_amount'),
            'lines' => JournalLineResource::collection($this->whenLoaded('lines')),
        ];
    }
}
