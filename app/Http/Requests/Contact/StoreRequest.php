<?php

namespace App\Http\Requests\Contact;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,id'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'integer', 'in:1,2,3'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'tel' => ['required', 'string', 'regex:/\A[0-9]{10,11}\z/'],
            'address' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:255'],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:tags,id'],
            'detail' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'string' => ':attributeは文字列で入力してください。',
            'max' => ':attributeは:max文字以内で入力してください。',
            'category_id.required' => 'お問い合わせの種類を選択してください。',
            'category_id.integer' => 'お問い合わせの種類を正しく選択してください。',
            'category_id.exists' => '選択したお問い合わせの種類が見つかりません。',
            'gender.required' => '性別を選択してください。',
            'gender.integer' => '性別を正しく選択してください。',
            'gender.in' => '性別を正しく選択してください。',
            'email.email' => 'メールアドレスは有効なメールアドレス形式で入力してください。',
            'tel.regex' => '電話番号はハイフンなしの半角数字10〜11桁で入力してください。',
            'tag_ids.array' => 'タグを正しく選択してください。',
            'tag_ids.*.required' => 'タグを正しく選択してください。',
            'tag_ids.*.integer' => 'タグを正しく選択してください。',
            'tag_ids.*.distinct' => '同じタグを重複して選択することはできません。',
            'tag_ids.*.exists' => '選択したタグが見つかりません。',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'お問い合わせの種類',
            'first_name' => '名',
            'last_name' => '姓',
            'gender' => '性別',
            'email' => 'メールアドレス',
            'tel' => '電話番号',
            'address' => '住所',
            'building' => '建物名',
            'tag_ids' => 'タグ',
            'tag_ids.*' => 'タグ',
            'detail' => 'お問い合わせ内容',
        ];
    }
}
