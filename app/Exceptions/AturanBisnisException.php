<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Pelanggaran aturan bisnis (stok kurang, melebihi sisa jatah, dst).
 * Otomatis dirender sebagai kembali ke formulir dengan pesan berbahasa Indonesia.
 */
class AturanBisnisException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'aturan')
    {
        parent::__construct($message);
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'errors' => [$this->field => [$this->getMessage()]]], 422);
        }

        return back()->withInput()->withErrors([$this->field => $this->getMessage()]);
    }
}
