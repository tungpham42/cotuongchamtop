<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShareholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bank_account' => preg_replace('/[\s.\-]/', '', (string) $this->input('bank_account')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'bank_bin' => ['required', Rule::in(array_keys(config('shareholders.banks')))],
            'bank_account' => ['required', 'regex:/^[A-Za-z0-9]{4,19}$/'],
            'email' => ['required', 'email', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999999'],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'họ tên', 'bank_bin' => 'ngân hàng', 'bank_account' => 'số tài khoản',
            'email' => 'email', 'amount' => 'số tiền', 'paid_at' => 'ngày thanh toán',
        ];
    }
}
