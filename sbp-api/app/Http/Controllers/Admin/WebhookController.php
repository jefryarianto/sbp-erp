<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\WebhookManager;
use Illuminate\View\View;

/**
 * Admin controller for webhook management page
 */
class WebhookController extends Controller
{
    /**
     * Show webhook management page
     */
    public function index(): View
    {
        return view('admin.webhooks.index');
    }
}