<head>
    <title>پرسش جدید | مدیریت پروژه</title>
</head>
<x-dashboard-layout>
    <div class="max-w-2xl">
        <a href="{{ route('questions.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-blue-600 mb-4">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
            بازگشت به پرسش‌ها
        </a>

        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">پرسش جدید</h1>
        <p class="text-slate-500 text-sm mt-1 mb-6">پرسش شما فقط برای مالک و مدیران همان پروژه نمایش داده می‌شود.</p>

        @if($projects->isEmpty())
            <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center text-slate-500 text-sm">
                شما عضو هیچ پروژه‌ای نیستید، بنابراین نمی‌توانید پرسشی ثبت کنید.
            </div>
        @else
            <form action="{{ route('questions.store') }}" method="POST" enctype="multipart/form-data"
                  class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 space-y-5">
                @csrf

                <div>
                    <label for="project_id" class="block text-sm font-medium text-slate-700 mb-1.5">پروژه</label>
                    <select id="project_id" name="project_id" required
                            class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="">انتخاب پروژه</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) $selectedProjectId === (string) $project->id)>
                                {{ $project->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('project_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="subject" class="block text-sm font-medium text-slate-700 mb-1.5">عنوان</label>
                    <input id="subject" type="text" name="subject" value="{{ old('subject') }}" maxlength="150" required
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('subject')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-slate-700 mb-1.5">متن پرسش</label>
                    <textarea id="body" name="body" rows="7" maxlength="5000" required
                              class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm resize-y focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('questions.partials.file-input', ['id' => 'question-attachments'])

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('questions.index') }}" class="px-4 py-2.5 text-sm text-slate-500 hover:text-slate-700">انصراف</a>
                    <button type="submit"
                            class="px-5 py-2.5 bg-blue-600 text-white text-sm font-medium rounded-xl hover:bg-blue-700 transition">
                        ارسال پرسش
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-dashboard-layout>
