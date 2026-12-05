<?php

namespace App\Http\Requests;

/**
 * Shared Persian validation messages for question / reply attachments.
 */
class QuestionAttachmentMessages
{
    public static function messages(): array
    {
        $maxMb = round(config('questions.max_file_size_kb') / 1024, 1);
        $maxFiles = config('questions.max_files');

        return [
            'project_id.required' => 'پروژه را انتخاب کنید.',
            'project_id.exists' => 'شما عضو این پروژه نیستید.',
            'subject.required' => 'عنوان پرسش را وارد کنید.',
            'subject.min' => 'عنوان باید حداقل ۳ کاراکتر باشد.',
            'subject.max' => 'عنوان نباید بیشتر از ۱۵۰ کاراکتر باشد.',
            'body.required' => 'متن پرسش را وارد کنید.',
            'body.min' => 'متن باید حداقل ۳ کاراکتر باشد.',
            'body.max' => 'متن نباید بیشتر از ۵۰۰۰ کاراکتر باشد.',
            'attachments.max' => "حداکثر {$maxFiles} فایل می‌توانید پیوست کنید.",
            'attachments.*.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'attachments.*.uploaded' => "آپلود فایل ناموفق بود. حجم هر فایل نباید بیشتر از {$maxMb} مگابایت باشد.",
            'attachments.*.max' => "حجم هر فایل نباید بیشتر از {$maxMb} مگابایت باشد.",
            'attachments.*.mimes' => 'فرمت فایل مجاز نیست. فرمت‌های مجاز: ' . implode(', ', config('questions.allowed_extensions')),
        ];
    }
}
