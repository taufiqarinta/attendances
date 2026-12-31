<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PrintController extends Controller
{
    public function showPrintPage()
    {
        return view('izin.print');
    }

    public function showPrintCutiPage()
    {
        return view('izin.print-cuti');
    }
}