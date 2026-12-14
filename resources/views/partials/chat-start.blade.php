<div class="chat-new" data-chat-new>
    <button class="chat-new-button" type="button" data-chat-start-toggle aria-expanded="false" aria-label="Start new chat" title="Start new chat"><i data-lucide="square-plus"></i><span data-ar="محادثة جديدة" data-en="New chat">محادثة جديدة</span></button>
    <div class="chat-new-picker" data-chat-start-picker hidden>
        <strong data-ar="اختر شخصًا للمراسلة" data-en="Select someone to message">اختر شخصًا للمراسلة</strong>
        <div class="chat-new-list">
            @forelse($chatContacts as $contact)
                <a href="{{ $chatBase }}?conversation={{ $contact->id }}">
                    @if($contact->role==='driver' && $contact->driver?->profile_photo_url)<img loading="lazy" decoding="async" src="{{ $contact->driver->profile_photo_url }}" alt="">@else<span class="avatar"><i data-lucide="user"></i></span>@endif
                    <span data-ar="{{ $contact->name ?: $contact->name }}" data-en="{{ $contact->name }}">{{ $contact->name ?: $contact->name }}</span>
                </a>
            @empty
                @if(auth()->user()->role === 'student')<a href="{{ route('student.drivers.index') }}" data-ar="ابحث عن سائق" data-en="Find a driver">ابحث عن سائق</a>@else<p data-ar="لا يوجد طلاب للمراسلة." data-en="No students to message yet.">لا يوجد طلاب للمراسلة.</p>@endif
            @endforelse
        </div>
    </div>
</div>
