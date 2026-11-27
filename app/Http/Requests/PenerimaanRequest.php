<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** FR-12: penerimaan gas dari agen. */
class PenerimaanRequest extends FormRequest
{
    protected $errorBag = 'terima';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1', 'max:2000'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
