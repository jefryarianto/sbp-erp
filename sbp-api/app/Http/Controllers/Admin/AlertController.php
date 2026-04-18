<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\Alert;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function markAsRead(Alert $alert): JsonResponse
    {
        $alert->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'alert' => $alert,
        ]);
    }

    public function markAllAsRead(): JsonResponse
    {
        Alert::query()->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function getUnreadCount(): JsonResponse
    {
        return response()->json([
            'count' => Alert::query()->where('is_read', false)->count(),
        ]);
    }
}
