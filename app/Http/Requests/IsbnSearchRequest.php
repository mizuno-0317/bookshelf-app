<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IsbnSearchRequest extends FormRequest
{
    /**
     * リクエストを実行する権限があるかどうか確認する
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーション対象のデータを取得する
     */
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'isbn' => $this->route('isbn'),
        ]);
    }

    /**
     * バリデーションルールを取得する
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'isbn' => ['required', 'digits:13'],
        ];
    }

    /**
     * バリデーションエラーメッセージを取得する
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'isbn.required' => 'ISBNを入力してください',
            'isbn.digits' => 'ISBNは13桁で入力してください',
        ];
    }
}
