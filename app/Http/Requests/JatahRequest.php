<?php

namespace App\Http\Requests;

use App\Models\Jatah;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi UC-03 (FR-04). */
class JatahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama_pemesan');

        if (is_string($nama)) {
            $this->merge(['nama_pemesan' => trim($nama)]);
        }
    }

    public function rules(): array
    {
        $telepon = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'];

        return [
            'nama_pemesan' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $namaNormal = $this->normalisasiNama($value);
                    $telepon = $this->input('telepon_pemesan');
                    $teleponNormal = is_string($telepon) && trim($telepon) !== ''
                        ? preg_replace('/\D+/', '', $telepon)
                        : null;

                    $query = Jatah::berjalan();
                    $jatah = $this->route('jatah');
                    if ($jatah instanceof Jatah) {
                        $query->where('id', '!=', $jatah->getKey());
                    }

                    foreach ($query->get(['id', 'nama_pemesan', 'telepon_pemesan']) as $lain) {
                        if ($this->normalisasiNama($lain->nama_pemesan) !== $namaNormal) {
                            continue;
                        }

                        $teleponLain = trim((string) $lain->telepon_pemesan);
                        if ($teleponNormal !== null && $teleponLain !== '') {
                            $teleponLainNormal = preg_replace('/\D+/', '', $teleponLain);
                            if ($teleponLainNormal !== $teleponNormal) {
                                continue;
                            }
                        }

                        $fail(sprintf(
                            'Sudah ada jatah yang masih berjalan atas nama ini (kode %s). Jika ini orang yang berbeda, tambahkan keterangan pada nama, misalnya: Pak Tono (Gang Mawar).',
                            $lain->kode,
                        ));

                        return;
                    }
                },
            ],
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

    private function normalisasiNama(string $nama): string
    {
        $nama = preg_replace('/\s+/u', ' ', trim($nama)) ?? trim($nama);

        return mb_strtolower($nama);
    }
}
