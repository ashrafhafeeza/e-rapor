<?php

namespace App\Http\Requests\Administration;

class UpdateKelasRequest extends StoreKelasRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('classes.manage') ?? false;
    }
}
