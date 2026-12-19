<?php

namespace App\Http\Requests;

use App\Http\Controllers\BranchCustomerController;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->role === User::ROLE_BRANCH
            && $user->branch_id !== null
            && $user->is_active;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('service_id') && $this->input('service_id') !== null) {
            $merge['service_id'] = preg_replace('/\s+/', '', (string) $this->input('service_id'));
        }

        if ($this->has('order_id') && $this->input('order_id') !== null) {
            $merge['order_id'] = trim((string) $this->input('order_id'));
        }

        if ($this->has('no_hp_utama') && $this->input('no_hp_utama') !== null) {
            $cleanedPhone = preg_replace('/[\s\-.()]+/', '', (string) $this->input('no_hp_utama'));
            $merge['no_hp_utama'] = $cleanedPhone !== '' ? $cleanedPhone : null;
        }

        if ($this->has('email') && $this->input('email') !== null) {
            $cleanedEmail = trim((string) $this->input('email'));
            $merge['email'] = $cleanedEmail !== '' ? $cleanedEmail : null;
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $branchId = (int) $this->user()->branch_id;
        $allowedAgencyIds = BranchCustomerController::allowedAgencyIdsForBranch($branchId);

        return [
            'service_id' => ['required', 'integer', 'min:1', 'unique:customers,service_id'],
            'order_id' => ['required', 'string', 'max:50', 'unique:customers,order_id'],
            'agency_id' => [
                'nullable',
                'integer',
                Rule::exists('agencies', 'id')->where('is_active', true),
                Rule::in($allowedAgencyIds),
            ],
            'cluster' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'sto' => ['nullable', 'string', 'max:50'],
            'team_leader' => ['nullable', 'string', 'max:100'],
            'kode_sf' => [
                'nullable',
                'string',
                'max:50',
                Rule::exists('sales', 'kode_sf')->where('branch_id', $branchId),
            ],
            'nama_pelanggan' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'no_hp_utama' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat_pemasangan' => ['nullable', 'string'],
            'paket' => ['nullable', 'string', 'max:150'],
            'harga_paket' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'biaya_pasang' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'tanggal_ps' => ['nullable', 'date'],
            'tanggal_mulai_bayar_tagihan' => [
                'nullable',
                'date',
                Rule::when($this->filled('tanggal_ps'), ['after_or_equal:tanggal_ps']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Service ID wajib diisi.',
            'service_id.integer' => 'Service ID harus berupa angka.',
            'service_id.unique' => 'Service ID sudah terdaftar di sistem.',
            'order_id.required' => 'Order ID wajib diisi.',
            'order_id.max' => 'Order ID maksimal 50 karakter.',
            'order_id.unique' => 'Order ID sudah terdaftar di sistem.',
            'agency_id.in' => 'Agency yang dipilih tidak terhubung dengan Branch Anda.',
            'nama_pelanggan.required' => 'Nama lengkap pelanggan wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'kode_sf.exists' => 'Kode SF tidak ditemukan atau bukan bagian dari Branch Anda.',
            'no_hp_utama.regex' => 'Nomor HP hanya boleh berisi angka (atau tanda + di awal).',
            'harga_paket.numeric' => 'Harga paket harus berupa angka.',
            'biaya_pasang.numeric' => 'Biaya pasang harus berupa angka.',
            'tanggal_mulai_bayar_tagihan.after_or_equal' => 'Tanggal mulai bayar tagihan tidak boleh lebih awal dari Tanggal PS.',
        ];
    }
}