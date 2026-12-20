<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadingPlanRequest extends FormRequest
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
            'book_id' => [
                'required',
                'exists:books,id',
                Rule::unique('reading_plans', 'book_id')
                    ->where('user_id', auth()->id())
                    ->where('status', 'in progress'),
            ],
            'target_date' => 'required|date',
        ];
    }

    /**
     * メッセージルールの取得
     */
    public function messages(): array
    {
        return [
            'book_id.required' => '書籍を選択してください',
            'book_id.exists' => '登録されていない書籍です',
            'book_id.unique' => '読書中の書籍は重複して登録できません',
            'target_date.required' => '目標日の設定は必須です',
            'target_date.date' => '日付形式で入力してください',
        ];
    }
}
