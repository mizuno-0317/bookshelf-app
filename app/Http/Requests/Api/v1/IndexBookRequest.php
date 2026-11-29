<?php

namespace App\Http\Requests\Api\v1;

use Illuminate\Foundation\Http\FormRequest;

class IndexBookRequest extends FormRequest
{
    /**
     * リクエストの認可
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'keyword' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'genre_id.integer' => 'ジャンルの値が不正です',
            'genre_id.exists' => 'ジャンルが存在しません',
            'keyword.max' => 'キーワードは255文字以内で入力してください',
        ];
    }
}
