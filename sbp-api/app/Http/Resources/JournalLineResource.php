<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'coa_id' => $this->coa_id,
            'dr_amount' => $this->dr_amount,
            'cr_amount' => $this->cr_amount,
            'project_id' => $this->project_id,
            'quarry_id' => $this->quarry_id,
            'description' => $this->description,
            'project' => $this->whenLoaded('project', fn () => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ] : null),
            'quarry' => $this->whenLoaded('quarry', fn () => $this->quarry ? [
                'id' => $this->quarry->id,
                'name' => $this->quarry->name,
            ] : null),
            'coa' => $this->whenLoaded('coa', fn () => $this->coa ? [
                'id' => $this->coa->id,
                'code' => $this->coa->code,
                'name' => $this->coa->name,
            ] : null),
        ];
    }
}
