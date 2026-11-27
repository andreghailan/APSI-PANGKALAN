<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi UC-01 (FR-01). Dipakai untuk simpan baru dan koreksi. */
class PenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'harga_satuan' => is_string($this->harga_satuan) ? preg_replace('/\D+/', '', $this->harga_satuan) : $this->harga_satuan,
            'jatah_id' => $this->filled('jatah_id') ? $this->jatah_id : null,
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nama_pembeli' => ['required', 'string', 'max:100'],
            'jumlah_tabung' => ['required', 'integer', 'min:1', 'max:500'],
            'harga_satuan' => ['required', 'integer', 'min:0', 'max:1000000'],
            'jatah_id' => ['nullable', 'integer', 'exists:jatah,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];

        // UC-01 langkah 3 / alt 3a: pemilik wajib mencocokkan orang yang datang dengan pengambil yang berhak.
        if ($this->isMethod('post') && $this->filled('jatah_id')) {
            $rules['konfirmasi_pengambil'] = ['accepted'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'konfirmasi_pengambil.accepted' => 'Cocokkan dulu orang yang datang dengan pengambil yang berhak, lalu centang konfirmasinya.',
            'tanggal.before_or_equal' => 'Tanggal transaksi tidak boleh lebih dari hari ini.',
        ];
    }
}
