<div class="notifications-page" data-notifications data-notification-read-url="{{ route('activity.notifications.read') }}">
    <div class="notification-toolbar"><button type="button" data-mark-all data-ar="تحديد الكل كمقروء" data-en="Mark all as read">تحديد الكل كمقروء</button></div>
    @forelse($notifications->groupBy(fn($notice) => $notice->created_at->isToday() ? 'today' : 'earlier') as $group=>$notices)
    <section class="notification-group"><h2 data-ar="{{ $group==='today'?'اليوم':'سابقًا' }}" data-en="{{ $group==='today'?'Today':'Earlier' }}">{{ $group==='today'?'اليوم':'سابقًا' }}</h2>
    @foreach($notices as $notice)
    <article class="notification-row {{ $notice->read_at ? '' : 'unread' }}"><div><strong data-ar="{{ $notice->localized('title','ar') }}" data-en="{{ $notice->localized('title','en') }}">{{ $notice->title }}</strong><p data-ar="{{ $notice->localized('body','ar') }}" data-en="{{ $notice->localized('body','en') }}">{{ $notice->body }}</p>
    @if(!$notice->read_at)<button type="button" data-mark-read data-notification-id="{{ $notice->id }}" data-ar="تحديد كمقروء" data-en="Mark as read">تحديد كمقروء</button>@endif
    @if($group==='earlier')<small data-date-single="{{ $notice->created_at->toDateString() }}">{{ $notice->created_at->format('Y-m-d') }}</small>@endif
    </div>@if($group==='today')<small>{{ $notice->created_at->format('h:i A') }}</small>@endif</article>
    @endforeach</section>
    @empty<div class="empty-state" data-ar="لا توجد إشعارات." data-en="No notifications yet.">لا توجد إشعارات.</div>@endforelse
</div>
