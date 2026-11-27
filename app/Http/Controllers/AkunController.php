<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkunRequest;

class AkunController extends Controller
{
    public function edit()
    {
        return view('akun.edit');
    }

    public function update(AkunRequest $request)
    {
        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('akun.edit')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}
