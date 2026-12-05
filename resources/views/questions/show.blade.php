<head>
    <title>{{ $question->subject }} | پرسش و پاسخ</title>
</head>
<x-dashboard-layout>
    @php
        $backUrl = $fromManage ? route('questions.manage') : route('questions.index');
        $isAsker = (int) auth()->id() === (int) $question->user_id;

        $roleOf = function ($user) use ($question) {
            if ((int) $user->id === (int) $question->project->owner_id) {
                return ['مالک پروژه', 'bg-amber-50 text-amber-700'];
            }
            if ((int) $user->id === (int) $question->user_id) {
                return ['پرسشگر', 'bg-slate-100 text-slate-600'];
            }

            return ['مدیر پروژه', 'bg-blue-50 text-blue-700'];
        };
    @endphp

    <div class="max-w-3xl">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-blue-600 mb-4">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
            {{ $fromManage ? 'بازگشت به پرسش‌های دریافتی' : 'بازگشت به پرسش‌ها' }}
        </a>

        @if(session('success'))
            <div class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Question --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 break-words min-w-0">{{ $question->subject }}</h1>
                @include('questions.partials.status-badge', ['status' => $question->status])
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                <span>پروژه: <span class="text-slate-600">{{ $question->project->name }}</span></span>
                <span>پرسشگر: <span class="text-slate-600">{{ $question->user->name }}</span></span>
                <span>{{ verta($question->created_at)->format('Y/m/d H:i') }}</span>
            </div>

            <p class="mt-4 text-sm leading-7 text-slate-700 whitespace-pre-line break-words">{{ $question->body }}</p>

            @include('questions.partials.attachments', ['attachments' => $question->attachments])

            <div class="mt-5 pt-4 border-t border-slate-100 flex justify-end">
                @can('close', $question)
                    <form action="{{ route('questions.close', $question) }}" method="POST"
                          onsubmit="return confirm('این پرسش بسته شود؟ پس از بستن، پاسخ جدیدی نمی‌توان ثبت کرد.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-4 py-2 text-sm text-slate-600 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            بستن پرسش
                        </button>
                    </form>
                @endcan

                @can('reopen', $question)
                    <form action="{{ route('questions.reopen', $question) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-4 py-2 text-sm text-blue-600 border border-blue-200 rounded-xl hover:bg-blue-50 transition">
                            باز کردن دوباره
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        {{-- Replies --}}
        <div class="mt-6 space-y-3">
            <h2 class="text-sm font-semibold text-slate-500">
                پاسخ‌ها ({{ $question->replies->count() }})
            </h2>

            @forelse($question->replies as $reply)
                @php [$roleLabel, $roleClass] = $roleOf($reply->user); @endphp
                <div class="bg-white border rounded-2xl p-4 sm:p-5 {{ (int) $reply->user_id === (int) $question->user_id ? 'border-slate-200' : 'border-blue-100' }}">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-slate-200 flex items-center justify-center text-sm font-semibold flex-shrink-0">
                            {{ mb_substr($reply->user->name ?? 'U', 0, 1) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">
                                {{ $reply->user->name }}
                                <span class="mr-1 px-2 py-0.5 rounded-full text-[11px] font-normal {{ $roleClass }}">{{ $roleLabel }}</span>
                            </p>
                            <p class="text-xs text-slate-400">{{ verta($reply->created_at)->format('Y/m/d H:i') }}</p>
                        </div>
                    </div>

                    @if(filled($reply->body))
                        <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line break-words">{{ $reply->body }}</p>
                    @endif

                    @include('questions.partials.attachments', ['attachments' => $reply->attachments])
                </div>
            @empty
                <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-6 text-center text-sm text-slate-400">
                    @if($isAsker)
                        هنوز پاسخی ثبت نشده است. مالک یا مدیران پروژه به‌زودی پاسخ می‌دهند.
                    @else
                        این پرسش هنوز پاسخی ندارد.
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Reply form --}}
        @can('reply', $question)
            <form action="{{ route('questions.replies.store', $question) }}" method="POST" enctype="multipart/form-data"
                  class="mt-6 bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 space-y-4">
                @csrf

                <h2 class="text-sm font-semibold text-slate-700">
                    {{ $isAsker ? 'ارسال پیام تکمیلی' : 'ثبت پاسخ' }}
                </h2>

                <div>
                    <textarea name="body" rows="5" maxlength="5000" placeholder="{{ $isAsker ? 'توضیح بیشتر...' : 'پاسخ خود را بنویسید...' }}"
                              class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm resize-y focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('questions.partials.file-input', ['id' => 'reply-attachments'])

                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 bg-blue-600 text-white text-sm font-medium rounded-xl hover:bg-blue-700 transition">
                        {{ $isAsker ? 'ارسال' : 'ثبت پاسخ' }}
                    </button>
                </div>
            </form>
        @else
            @if($question->isClosed())
                <p class="mt-6 text-center text-sm text-slate-400">این پرسش بسته شده است.</p>
            @endif
        @endcan
    </div>
</x-dashboard-layout>
