<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreQuestionReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:' . config('questions.max_files')],
            'attachments.*' => [
                'bail',
                'file',
                'max:' . config('questions.max_file_size_kb'),
                'mimes:' . implode(',', config('questions.allowed_extensions')),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $body = trim((string) $this->input('body', ''));
                $files = $this->file('attachments', []);

                if ($body === '' && count($files) === 0) {
                    $validator->errors()->add('body', 'متن پاسخ را بنویسید یا حداقل یک فایل پیوست کنید.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'body' => 'متن پاسخ',
            'attachments' => 'فایل‌ها',
        ];
    }

    public function messages(): array
    {
        return QuestionAttachmentMessages::messages();
    }
}
