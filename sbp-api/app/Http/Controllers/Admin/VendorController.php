<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class VendorController extends Controller
{
    public function index()
    {
        return view('admin.vendors.index');
    }
}
