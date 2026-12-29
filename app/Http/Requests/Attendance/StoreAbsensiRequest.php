<?php

namespace App\Http\Requests\Attendance;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAbsensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Wali Kelas');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rombel_id' => ['required', 'integer', 'min:1'],
            'absensi' => ['required', 'array', 'min:1'],
            'absensi.*' => ['required', 'array:sakit,izin,alpa,total_hadir'],
            'absensi.*.sakit' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'absensi.*.izin' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'absensi.*.alpa' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'absensi.*.total_hadir' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rombel_id.required' => 'Pilih rombel yang akan dicatat.',
            'absensi.required' => 'Data absensi siswa wajib diisi.',
            'absensi.*.sakit.integer' => 'Jumlah sakit harus berupa bilangan bulat.',
            'absensi.*.sakit.min' => 'Jumlah sakit tidak boleh negatif.',
            'absensi.*.izin.integer' => 'Jumlah izin harus berupa bilangan bulat.',
            'absensi.*.izin.min' => 'Jumlah izin tidak boleh negatif.',
            'absensi.*.alpa.integer' => 'Jumlah alpa harus berupa bilangan bulat.',
            'absensi.*.alpa.min' => 'Jumlah alpa tidak boleh negatif.',
            'absensi.*.total_hadir.integer' => 'Total hadir harus berupa bilangan bulat.',
            'absensi.*.total_hadir.min' => 'Total hadir tidak boleh negatif.',
        ];
    }
}
