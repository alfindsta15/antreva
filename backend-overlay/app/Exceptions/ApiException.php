<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Error domain yang aman ditampilkan ke klien (tanpa detail internal database). */
class ApiException extends RuntimeException
{
    public function __construct(string $message, private int $status = 400, private array $errors = [])
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => (object) $this->errors,
        ], $this->status);
    }
}
