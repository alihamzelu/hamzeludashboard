<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'project_id' => [
                'required',
                'integer',
                // Only projects the current user is a member of.
                Rule::exists('project_members', 'project_id')
                    ->where('user_id', $this->user()->id),
            ],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:3', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:' . config('questions.max_files')],
            'attachments.*' => [
                'bail',
                'file',
                'max:' . config('questions.max_file_size_kb'),
                'mimes:' . implode(',', config('questions.allowed_extensions')),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'project_id' => 'پروژه',
            'subject' => 'عنوان',
            'body' => 'متن پرسش',
            'attachments' => 'فایل‌ها',
        ];
    }

    public function messages(): array
    {
        return QuestionAttachmentMessages::messages();
    }
}
