<?php

namespace App\Http\Requests;

use App\Services\CekJatahService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CekJatahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'telepon' => ['required', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $v) {
                if ($v->errors()->has('telepon')) {
                    return;
                }

                $pencarian = trim($this->input('telepon'));
                if (preg_match('/^[0-9+\-\s()]+$/', $pencarian)) {
                    if (mb_strlen($pencarian) > 20) {
                        $v->errors()->add('telepon', 'Nomor HP terlalu panjang.');
                    } elseif (! CekJatahService::nomorValid($pencarian)) {
                        $v->errors()->add('telepon', 'Nomor HP terlalu pendek. Ketik lengkap, mis. 0812-3456-7890.');
                    }
                } elseif (mb_strlen($pencarian) < 2) {
                    $v->errors()->add('telepon', 'Ketik minimal 2 karakter nama atau nomor HP lengkap.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'telepon.required' => 'Nama atau nomor HP wajib diisi.',
            'telepon.max' => 'Nama atau nomor HP terlalu panjang.',
        ];
    }
}
