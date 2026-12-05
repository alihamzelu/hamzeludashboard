@if($attachments->isNotEmpty())
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($attachments as $attachment)
            @if($attachment->isImage())
                <a href="{{ route('questions.attachments.show', $attachment) }}" target="_blank" rel="noopener"
                   class="block w-28 h-28 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 hover:border-blue-300 transition"
                   title="{{ $attachment->original_name }}">
                    <img src="{{ route('questions.attachments.show', $attachment) }}"
                         alt="{{ $attachment->original_name }}" loading="lazy"
                         class="w-full h-full object-cover">
                </a>
            @else
                <a href="{{ route('questions.attachments.show', $attachment) }}"
                   class="flex items-center gap-2 max-w-full px-3 py-2 rounded-xl border border-slate-200 bg-white hover:border-blue-300 hover:bg-blue-50 transition">
                    <svg class="w-5 h-5 text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                    </svg>
                    <span class="min-w-0">
                        <span class="block text-sm text-slate-700 truncate max-w-[220px]" dir="auto">{{ $attachment->original_name }}</span>
                        <span class="block text-xs text-slate-400" dir="ltr">{{ $attachment->formatted_size }}</span>
                    </span>
                </a>
            @endif
        @endforeach
    </div>
@endif
