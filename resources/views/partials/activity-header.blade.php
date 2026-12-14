@php($notificationUrl = auth()->user()->role === 'student' ? route('student.page','notifications') : (auth()->user()->role === 'driver' ? route('driver.page','notifications') : '#'))
<div class="topbar-activity" data-notification-widget data-notification-url="{{ route('activity.notifications') }}" data-notification-read-url="{{ route('activity.notifications.read') }}" data-badges-url="{{ route('activity.badges') }}">
    <button class="topbar-notification" type="button" data-notification-toggle aria-label="Notifications" aria-expanded="false" aria-controls="notification-preview"><i data-lucide="bell"></i><span class="notification-dot" data-notification-dot hidden></span></button>
    <div class="notification-dropdown" id="notification-preview" role="region" aria-labelledby="notification-preview-title" data-notification-dropdown hidden>
        <strong id="notification-preview-title" data-ar="آخر الإشعارات" data-en="Recent notifications">آخر الإشعارات</strong>
        <div data-notification-latest></div>
        <a href="{{ $notificationUrl }}" data-ar="عرض الكل" data-en="View all">عرض الكل</a>
    </div>
</div>
