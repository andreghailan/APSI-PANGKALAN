<?php

namespace App\Http\Requests;

use App\Models\JadwalGas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** FR-08: jadwal gas yang sudah diketahui dari agen. */
class JadwalRequest extends FormRequest
{
    protected $errorBag = 'jadwal';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_estimasi' => ['required', 'date_format:Y-m-d'],
            'jam_estimasi' => ['nullable', 'date_format:H:i'],
            'perkiraan_jumlah' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'status' => ['required', Rule::in(array_keys(JadwalGas::LABEL))],
            'sumber_info' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
