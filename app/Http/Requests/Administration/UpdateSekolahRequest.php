<?php

namespace App\Http\Requests\Administration;

class UpdateSekolahRequest extends StoreSekolahRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('schools.update') ?? false;
    }
}
