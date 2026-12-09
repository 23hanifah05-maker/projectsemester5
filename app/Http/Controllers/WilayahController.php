<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WilayahController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tingkat' => 'required|integer|between:1,4',
            'parent' => 'nullable|string|max:10',
        ]);

        $query = DB::table('wilayah')->where('tingkat', $data['tingkat']);

        if ($data['tingkat'] > 1) {
            $query->where('parent_id', $data['parent'] ?? '');
        }

        return response()->json(
            $query->orderBy('nama')->get(['id', 'nama'])
        );
    }
}