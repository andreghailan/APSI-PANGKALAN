<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FR-13: penyesuaian stok manual dari hasil hitung fisik, wajib beralasan. */
class PenyesuaianRequest extends FormRequest
{
    protected $errorBag = 'sesuai';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stok_fisik' => ['required', 'integer', 'min:0', 'max:100000'],
            'alasan' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['stok_fisik' => 'hasil hitung fisik'];
    }
}
