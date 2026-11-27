<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi UC-03 (FR-04). */
class JatahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $telepon = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'];

        return [
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'telepon_pemesan' => $telepon,
            'nama_pengambil' => ['required', 'string', 'max:100'],
            'telepon_pengambil' => $telepon,
            'jumlah_jatah' => ['required', 'integer', 'min:1', 'max:200'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'telepon_pemesan.regex' => 'Nomor telepon pemesan hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'telepon_pengambil.regex' => 'Nomor telepon pengambil hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ];
    }
}
