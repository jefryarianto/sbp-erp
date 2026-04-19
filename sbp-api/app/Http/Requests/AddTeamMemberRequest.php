<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'role_in_team' => ['nullable', 'string', 'in:leader,manager,admin,member'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih pengguna yang akan ditambahkan.',
            'user_id.uuid' => 'ID pengguna tidak valid.',
            'user_id.exists' => 'Pengguna tidak ditemukan.',
            'role_in_team.in' => 'Peran harus leader, manager, admin, atau member.',
        ];
    }
}
