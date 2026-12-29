<?php

namespace App\Http\Requests\Administration;

class UpdateSiswaRequest extends StoreSiswaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('students.update') ?? false;
    }
}
