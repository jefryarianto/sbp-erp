<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * V2 enhanced format with ISO 8601 dates and backward-compatible field aliases.
     */
    public function toArray(Request $request): array
    {
        return [
            // V2 fields
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user_name' => $this->user?->name,
            'action' => $this->action,
            'module' => $this->module,
            'reference_id' => $this->reference_id,
            'description' => $this->description,
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,

            // V2 enhanced: ISO 8601 date formatting
            'created_at' => $this->created_at?->toIso8601String(),

            // Backward compatibility: legacy field names
            'audit_log_id' => $this->id,
        ];
    }
}
