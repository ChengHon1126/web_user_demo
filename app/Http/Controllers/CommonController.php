<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Http\Request;

class CommonController extends Controller
{
    public function visibility(Request $request)
    {
        $tableName = $request->input('t');


        return view('partials.visibility-edit');
    }
}