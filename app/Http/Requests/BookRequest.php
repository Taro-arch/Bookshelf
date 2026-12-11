<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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

        $isbnRule = Rule::unique('books', 'isbn');

        // 編集時は、編集対象の書籍自身を重複チェックから除外する
        if ($book = $this->route('book')) {
            $isbnRule->ignore($book->id);
        }

        return [
            'title' => ['required', 'string'],
            'author' => ['required', 'string'],
            'isbn' => ['required', 'digits:13', $isbnRule],
            'published_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url'],
            'genres' => ['required', 'array', 'min:1'],
            'genres.*' => ['integer', 'exists:genres,id'],

        ];
    }

    public function messages(): array
    {
        return [

            'title.required' => 'タイトルを入力してください',
            'author.required' => '著者を入力してください',
            'isbn.required' => 'ISBNを入力してください',
            'isbn.digits' => 'ISBNはハイフンなしの13桁の数字で入力してください',
            'isbn.unique' => 'このISBNは既に登録されています',
            'published_date.required' => '出版日を選択してください',
            'image_url.url' => '正しいURL形式で入力してください',
            'genres.required' => 'ジャンルを選択してください',
            'genres.min' => 'ジャンルを1つ以上選択してください',

        ];
    }
}
