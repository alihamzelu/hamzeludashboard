@php
    $fileInputId = $id ?? 'attachments';
    $maxFiles = config('questions.max_files');
    $maxKb = config('questions.max_file_size_kb');
    $maxMb = round($maxKb / 1024, 1);
    $extensions = config('questions.allowed_extensions');
@endphp

<div data-file-input="{{ $fileInputId }}" data-max-files="{{ $maxFiles }}" data-max-kb="{{ $maxKb }}">
    <label for="{{ $fileInputId }}" class="block text-sm font-medium text-slate-700 mb-1.5">پیوست (اختیاری)</label>

    <input type="file" id="{{ $fileInputId }}" name="attachments[]" multiple
           accept="{{ collect($extensions)->map(fn ($e) => '.' . $e)->implode(',') }}"
           class="block w-full text-sm text-slate-500 file:ml-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-blue-50 file:text-blue-700 file:text-sm file:font-medium hover:file:bg-blue-100 cursor-pointer">

    <p class="mt-1.5 text-xs text-slate-400">
        حداکثر {{ $maxFiles }} فایل، هر فایل تا {{ $maxMb }} مگابایت.
        فرمت‌های مجاز: <span dir="ltr">{{ implode(', ', $extensions) }}</span>
    </p>

    <p class="mt-1 text-xs text-red-600 hidden" data-file-error></p>
    <ul class="mt-2 space-y-1 text-xs text-slate-500" data-file-list></ul>

    @error('attachments')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
    @foreach($errors->get('attachments.*') as $messages)
        @foreach($messages as $message)
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @endforeach
    @endforeach
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-file-input]').forEach(function (box) {
                var input = box.querySelector('input[type=file]');
                var list = box.querySelector('[data-file-list]');
                var error = box.querySelector('[data-file-error]');
                var maxFiles = parseInt(box.dataset.maxFiles, 10);
                var maxBytes = parseInt(box.dataset.maxKb, 10) * 1024;

                function format(bytes) {
                    return bytes >= 1048576
                        ? (bytes / 1048576).toFixed(1) + ' MB'
                        : Math.max(1, Math.round(bytes / 1024)) + ' KB';
                }

                input.addEventListener('change', function () {
                    var files = Array.from(input.files);
                    var problem = '';

                    if (files.length > maxFiles) {
                        problem = 'حداکثر ' + maxFiles + ' فایل می‌توانید انتخاب کنید.';
                    } else if (files.some(function (f) { return f.size > maxBytes; })) {
                        problem = 'حجم هر فایل نباید بیشتر از ' + (maxBytes / 1048576) + ' مگابایت باشد.';
                    }

                    list.innerHTML = '';
                    files.forEach(function (f) {
                        var li = document.createElement('li');
                        li.dir = 'auto';
                        li.textContent = f.name + ' (' + format(f.size) + ')';
                        list.appendChild(li);
                    });

                    if (problem) {
                        input.value = '';
                        list.innerHTML = '';
                        error.textContent = problem;
                        error.classList.remove('hidden');
                    } else {
                        error.classList.add('hidden');
                    }
                });
            });
        });
    </script>
@endonce
