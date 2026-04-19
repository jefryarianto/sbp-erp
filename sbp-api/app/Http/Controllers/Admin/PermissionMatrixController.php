<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionMatrixController extends Controller
{
    public function index()
    {
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        // Build matrix data
        $matrix = [];
        foreach ($roles as $role) {
            $rolePermissions = $role->permissions->pluck('name')->toArray();
            $matrix[$role->name] = $rolePermissions;
        }

        return view('admin.permissions.matrix', compact('roles', 'permissions', 'matrix'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'role_name' => 'required|exists:roles,name',
            'permission_name' => 'required|exists:permissions,name',
            'action' => 'required|in:give,revoke',
        ]);

        $role = Role::where('name', $request->role_name)->firstOrFail();
        $permission = Permission::where('name', $request->permission_name)->firstOrFail();

        $oldPermissions = $role->permissions->pluck('name')->toArray();

        if ($request->action === 'give') {
            $role->givePermissionTo($permission);
        } else {
            $role->revokePermissionTo($permission);
        }

        $newPermissions = $role->fresh()->permissions->pluck('name')->toArray();

        // Log to activity log
        app(ActivityLogService::class)->logWithOldNew(
            'permission_matrix_update',
            'permissions',
            $role->id,
            ['permissions' => $oldPermissions],
            ['permissions' => $newPermissions],
            "Update izin {$request->permission_name} untuk peran {$role->name}",
        );

        return response()->json([
            'success' => true,
            'message' => $request->action === 'give' 
                ? "Izin {$permission->name} berhasil diberikan ke peran {$role->name}."
                : "Izin {$permission->name} berhasil dicabut dari peran {$role->name}.",
        ]);
    }

    public function exportCsv()
    {
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $filename = 'permission_matrix_' . now()->format('Y-m-d_His') . '.csv';

        $headers = ['Role'];
        foreach ($permissions as $permission) {
            $headers[] = $permission->name;
        }

        $csvData = [implode(',', $headers)];

        foreach ($roles as $role) {
            $row = [$role->name];
            foreach ($permissions as $permission) {
                $hasPermission = $role->hasPermissionTo($permission->name) ? '1' : '0';
                $row[] = $hasPermission;
            }
            $csvData[] = implode(',', $row);
        }

        return response(implode("\n", $csvData), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
