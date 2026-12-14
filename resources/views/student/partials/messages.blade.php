<div class="messages-shell make-messages" data-live-chat data-chat-state-url="{{ route('activity.chat') }}" data-chat-base-url="{{ route('student.page','messages') }}" data-selected-conversation="{{ $selectedConversation['driver']->id ?? '' }}">
    <aside aria-label="Conversations">
        <header><span data-ar="المحادثات" data-en="Conversations">المحادثات</span>@include('partials.chat-start',['chatBase'=>route('student.page','messages')])</header>
        <div data-conversation-list>
        @forelse($conversations as $conversation)
        <a class="conversation-link {{ $selectedConversation && $selectedConversation['driver']->id === $conversation['driver']->id ? 'active' : '' }}" href="{{ route('student.page',['page'=>'messages','conversation'=>$conversation['driver']->id]) }}" data-conversation-id="{{ $conversation['driver']->id }}" @if($selectedConversation && $selectedConversation['driver']->id === $conversation['driver']->id) aria-current="true" @endif>
            <img src="{{ $conversation['driver']->driver->profile_photo_url }}" alt="">
            <div><strong data-ar="{{ $conversation['driver']->name ?: $conversation['driver']->name }}" data-en="{{ $conversation['driver']->name }}">{{ $conversation['driver']->name ?: $conversation['driver']->name }}</strong><small dir="auto">{{ $conversation['last']->body }}</small></div>
            @if($conversation['messages']->where('receiver_id',auth()->id())->whereNull('read_at')->count())<span class="chat-unread">{{ $conversation['messages']->where('receiver_id',auth()->id())->whereNull('read_at')->count() }}</span>@endif
        </a>
        @empty
        <p class="chat-empty" data-ar="لا توجد محادثات بعد." data-en="No conversations yet.">لا توجد محادثات بعد.</p>
        @endforelse
        </div>
    </aside>
    <section>
        @if($selectedConversation)
        <header class="chat-driver-header"><img src="{{ $selectedConversation['driver']->driver->profile_photo_url }}" alt=""><div><strong data-ar="{{ $selectedConversation['driver']->name ?: $selectedConversation['driver']->name }}" data-en="{{ $selectedConversation['driver']->name }}">{{ $selectedConversation['driver']->name ?: $selectedConversation['driver']->name }}</strong><span class="status-badge {{ $selectedConversation['driver']->status === 'active' ? 'success' : '' }}"><i data-lucide="{{ $selectedConversation['driver']->status === 'active' ? 'circle-check' : 'circle-minus' }}"></i><span data-ar="{{ $selectedConversation['driver']->status === 'active' ? 'نشط' : 'غير نشط' }}" data-en="{{ $selectedConversation['driver']->status === 'active' ? 'Active' : 'Inactive' }}">{{ $selectedConversation['driver']->status === 'active' ? 'نشط' : 'غير نشط' }}</span></span></div>@include('partials.chat-close',['chatCloseUrl'=>route('student.page','messages')])</header>
        <div class="chat-messages" data-chat-messages>
            @foreach($selectedConversation['messages'] as $message)
            <div class="chat-bubble {{ $message->sender_id === auth()->id() ? 'sent' : 'received' }}"><div dir="auto">{{ $message->body }}</div><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('g:i A') }}</time></div>
            @endforeach
        </div>
        
        <form class="chat-composer" method="POST" action="{{ route('student.messages.store') }}">
            @csrf
            <input type="hidden" name="receiver_id" value="{{ $selectedConversation['driver']->id }}">
            <input name="body" value="{{ old('body') }}" aria-label="Message" required maxlength="5000" autocomplete="off" data-placeholder-ar="اكتب رسالة..." data-placeholder-en="Type a message..." placeholder="اكتب رسالة...">
            <button type="submit" aria-label="إرسال الرسالة / Send message"><i data-lucide="send" aria-hidden="true"></i></button>
        </form>
        @else
        <div class="chat-empty"><i data-lucide="message-square"></i><p data-ar="اختر محادثة من القائمة أو ابدأ محادثة جديدة." data-en="Select a conversation or start a new chat.">اختر محادثة من القائمة أو ابدأ محادثة جديدة.</p></div>
        @endif
    </section>
</div>
