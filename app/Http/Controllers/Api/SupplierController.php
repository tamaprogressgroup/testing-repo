<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
   public function index(Request $request)
{
    
    return Supplier::select('id', 'name', 'code')->get();
}
}
