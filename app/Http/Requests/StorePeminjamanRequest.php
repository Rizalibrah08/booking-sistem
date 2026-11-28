<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StorePeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'asset_id'            => ['required', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'tgl_pakai'           => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai'           => ['required', 'date_format:H:i'],
            'jam_selesai'         => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'tujuan'              => ['required', 'string', 'max:1000'],
            'urgensi_score'       => ['required', 'integer', 'in:1,2,3,4'],

            // Student borrower fields
            'is_student_borrower' => ['sometimes', 'boolean'],
            'nama_siswa'          => ['required_if:is_student_borrower,1', 'nullable', 'string', 'max:255'],
            'guarantor_id'        => [
                'required_if:is_student_borrower,1',
                'nullable',
                // Penanggung jawab siswa harus akun Guru yang aktif.
                Rule::exists('users', 'id')->where('role', User::ROLE_GURU)->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_id.required'       => 'Aset wajib dipilih.',
            'asset_id.exists'         => 'Aset tidak ditemukan.',
            'tgl_pakai.required'      => 'Tanggal pakai wajib diisi.',
            'tgl_pakai.after_or_equal' => 'Tanggal pakai tidak boleh di masa lalu.',
            'jam_mulai.required'      => 'Jam mulai wajib diisi.',
            'jam_selesai.required'    => 'Jam selesai wajib diisi.',
            'jam_selesai.after'       => 'Jam selesai harus setelah jam mulai.',
            'tujuan.required'         => 'Tujuan peminjaman wajib diisi.',
            'urgensi_score.required'  => 'Tingkat urgensi wajib dipilih.',
            'nama_siswa.required_if'  => 'Nama siswa wajib diisi untuk peminjaman siswa.',
            'guarantor_id.required_if' => 'Guru penanggung jawab wajib dipilih untuk peminjaman siswa.',
            'guarantor_id.exists'      => 'Guru penanggung jawab harus akun dengan peran Guru.',
        ];
    }

    /**
     * Additional validation after standard rules pass.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        // Refactor preventif: sebelumnya satu closure dengan V(G) = 11 (zona risiko > 10),
        // kini dipecah menjadi tiga aturan dengan V(G) masing-masing ≤ 5.
        $validator->after(function (\Illuminate\Validation\Validator $validator) {
            $asset = $this->filled('asset_id') ? Asset::find($this->input('asset_id')) : null;

            $this->checkStudentRestriction($validator, $asset);
            $this->checkStartTimeNotPassed($validator);
            $this->checkAssetAvailable($validator, $asset);
        });
    }

    /**
     * Siswa tidak boleh meminjam aset restricted.
     */
    private function checkStudentRestriction(\Illuminate\Validation\Validator $validator, ?Asset $asset): void
    {
        if ($asset && $this->boolean('is_student_borrower') && $asset->isRestrictedForStudent()) {
            $validator->errors()->add('asset_id', "Aset \"{$asset->nama_aset}\" tidak dapat dipinjam oleh siswa (restricted).");
        }
    }

    /**
     * Jam mulai tidak boleh sudah lewat bila tanggal pakai = hari ini.
     */
    private function checkStartTimeNotPassed(\Illuminate\Validation\Validator $validator): void
    {
        if (! $this->filled(['tgl_pakai', 'jam_mulai']) || $validator->errors()->hasAny(['tgl_pakai', 'jam_mulai'])) {
            return;
        }

        if (Carbon::parse($this->input('tgl_pakai'))->isToday() && $this->input('jam_mulai') <= now()->format('H:i')) {
            $validator->errors()->add('jam_mulai', 'Jam mulai sudah lewat untuk hari ini.');
        }
    }

    /**
     * Aset harus berstatus tersedia.
     */
    private function checkAssetAvailable(\Illuminate\Validation\Validator $validator, ?Asset $asset): void
    {
        if ($asset && ! $asset->isAvailable()) {
            $validator->errors()->add('asset_id', "Aset \"{$asset->nama_aset}\" sedang tidak tersedia (status: {$asset->status}).");
        }
    }
}
