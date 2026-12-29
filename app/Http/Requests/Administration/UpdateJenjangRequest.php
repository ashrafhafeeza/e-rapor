<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Jenjang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenjangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $jenjang = $this->route('jenjang');

        abort_unless($jenjang instanceof Jenjang, 404);

        return [
            'kode_jenjang' => [
                'required',
                'string',
                'max:20',
                Rule::unique('jenjang', 'kode_jenjang')->ignore($jenjang),
            ],
            'nama_jenjang' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
