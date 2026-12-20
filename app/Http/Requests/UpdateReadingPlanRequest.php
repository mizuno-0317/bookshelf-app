<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReadingPlanRequest extends FormRequest
{
    /**
     * リクエストに対する認可
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルールの取得
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_date' => 'required|date',
        ];
    }

    /**
     * メッセージルールの取得
     */
    public function messages(): array
    {
        return [
            'target_date.required' => '目標日の設定は必須です',
            'target_date.date' => '日付形式で入力してください',
        ];
    }
}
