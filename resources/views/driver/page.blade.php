@extends('layouts.dashboard')
@php
$titles=['profile'=>['ملفي الشخصي','My Profile'],'vehicle'=>['مركبتي','My Vehicle'],'verification'=>['التحقق','Verification'],'availability'=>['مواعيد الرحلات','Trip Times'],'schedule'=>['جدولي','My Schedule'],'requests'=>['طلبات الاشتراك','Subscription Requests'],'active'=>['الاشتراكات النشطة','Active Subscriptions'],'payments'=>['المدفوعات','Payments'],'messages'=>['الرسائل','Messages'],'notifications'=>['الإشعارات','Notifications'],'ratings'=>['التقييمات والمراجعات','Ratings & Reviews'],'history'=>['سجل الاشتراكات','Booking History'],'emergency'=>['الطوارئ','Emergency']];
$daysAr=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت']; $daysEn=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
@endphp
@section('title',$titles[$page][0])
@section('page-title')<span data-ar="{{ $titles[$page][0] }}" data-en="{{ $titles[$page][1] }}">{{ $titles[$page][0] }}</span> @endsection
@section('content')<div class="driver-content driver-{{ $page }}">

@if($page==='profile')
<article class="driver-card driver-profile-head"><div class="driver-profile-photo-menu"><button type="button" class="driver-profile-photo-trigger" data-profile-photo-toggle aria-haspopup="dialog" aria-controls="profile-photo-dialog"><img src="{{ $driver->profile_photo_url }}" alt=""><span class="driver-profile-photo-badge"><i data-lucide="camera" aria-hidden="true"></i></span><span class="sr-only" data-ar="عرض صورة الملف الشخصي" data-en="View profile photo">عرض صورة الملف الشخصي</span></button></div><div><h1>{{ auth()->user()->name }}</h1><p>@include('student.partials.status',['status'=>$driver->verification_status==='approved'?'accepted':$driver->verification_status]) <span class="rating-pill">★ {{ $driver->rating }} ({{ $driver->reviews_count }} <span data-ar="تقييم" data-en="reviews">تقييم</span>)</span></p></div><button type="button" class="outline-action" data-edit-toggle data-edit-target="driver-profile-form"><i data-lucide="pencil"></i><span data-ar="تعديل" data-en="Edit">تعديل</span></button></article>
<dialog id="profile-photo-dialog" class="driver-profile-photo-dialog" data-profile-photo-dialog aria-labelledby="profile-photo-title"><header><strong id="profile-photo-title" data-ar="صورة الملف الشخصي" data-en="Profile photo">صورة الملف الشخصي</strong><button type="button" data-profile-photo-close aria-label="Close"><i data-lucide="x" aria-hidden="true"></i></button></header><div class="driver-profile-photo-preview"><img src="{{ $driver->profile_photo_url }}" alt="{{ auth()->user()->name }}"></div><form method="POST" action="{{ route('driver.profile.photo.update') }}" enctype="multipart/form-data">@csrf<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required hidden data-profile-photo-input><button type="button" data-profile-photo-update><i data-lucide="pencil" aria-hidden="true"></i><span data-ar="تعديل / تحديث الصورة" data-en="Edit / Update photo">تعديل / تحديث الصورة</span></button></form></dialog>
@error('photo')<p class="driver-profile-photo-error" role="alert">{{ $message }}</p>@enderror
<form class="driver-card driver-profile-form" id="driver-profile-form" method="POST" action="{{ route('driver.profile.update') }}">@csrf @method('PUT')<h2 data-ar="معلومات الاتصال والخدمة" data-en="Contact & Service Info">معلومات الاتصال والخدمة</h2><div class="driver-info-grid">
@foreach([['phone','phone','الهاتف','Phone',auth()->user()->phone],['mail','email','البريد الإلكتروني','Email',auth()->user()->email],['map-pin','service_area','منطقة الخدمة','Service Area',$driver->service_area],['clock','availability','فترة الخدمة','Service period',$driver->availability]] as $field)
<label><span class="driver-field-heading"><i data-lucide="{{ $field[0] }}" aria-hidden="true"></i><span data-ar="{{ $field[2] }}" data-en="{{ $field[3] }}">{{ $field[2] }}</span></span>
@if($field[1]==='availability')
<select name="availability" disabled data-edit-field><option value="morning" @selected($driver->availability==='morning')>Morning</option><option value="afternoon" @selected($driver->availability==='afternoon')>Afternoon</option><option value="morning_afternoon" @selected($driver->availability==='morning_afternoon')>Morning & Afternoon</option></select>
@elseif($field[1]==='service_area')
<select name="service_area" disabled data-edit-field required>@include('driver.partials.district-options',['selectedDistrict'=>old('service_area',$driver->service_area)])</select>
@else
<input name="{{ $field[1] }}" value="{{ $field[4] }}" disabled data-edit-field required>
@endif
</label>
@endforeach
<input type="hidden" name="name" value="{{ auth()->user()->name }}"><label class="driver-about-field"><span class="driver-field-heading"><i data-lucide="align-left" aria-hidden="true"></i><span data-ar="نبذة عني" data-en="About Me">نبذة عني</span></span><textarea name="service_description" disabled data-edit-field>{{ $driver->service_description }}</textarea></label></div><div class="driver-edit-actions"><button class="btn btn-primary" hidden data-edit-save data-ar="حفظ التغييرات" data-en="Save Changes">حفظ التغييرات</button><button class="driver-cancel-button" hidden data-edit-cancel type="button" data-ar="إلغاء" data-en="Cancel">إلغاء</button></div></form>
<div class="driver-stats"><article><strong>{{ $driver->reviews_count }}</strong><span data-ar="إجمالي التقييمات" data-en="Total Reviews">إجمالي التقييمات</span></article><article><strong>{{ $driver->rating }} / 5</strong><span data-ar="التقييم" data-en="Rating">التقييم</span></article></div>

@include('driver.partials.identity-document')

@elseif($page==='vehicle')
@include('driver.partials.vehicle')

@elseif($page==='availability')
@include('driver.partials.trip-times')

@elseif($page==='schedule')
@include('driver.partials.weekly-schedule')

@elseif($page==='requests')
@forelse($pending as $request)<article class="driver-card request-card-driver"><header><span><i data-lucide="user"></i></span><div><strong data-ar="{{ $request->student->user->name }}" data-en="{{ $request->student->user->name }}">{{ $request->student->user->name }}</strong><small>{{ $request->pickup_location }} → {{ $request->dropoff_location }}</small></div>@include('student.partials.status',['status'=>'pending'])</header><dl><div><dt data-ar="المسافة" data-en="Distance">المسافة</dt><dd>{{ $request->distance_km }} km</dd></div><div><dt data-ar="الفترة" data-en="Period">الفترة</dt><dd>@include('pricing.period-label',['periodStart'=>$request->start_date,'periodEnd'=>$request->end_date])</dd></div><div><dt data-ar="الجدول" data-en="Schedule">الجدول</dt><dd>@include('pricing.service-days',['subscription'=>$request])<br>@include('pricing.schedule-label',['subscription'=>$request])</dd></div><div><dt data-ar="السعر المتفق" data-en="Monthly subscription price">السعر المتفق</dt><dd>{{ number_format($request->monthly_price) }} SAR</dd></div><div><dt data-ar="الدفع" data-en="Payment">الدفع</dt><dd>{{ $request->payment_method }}</dd></div></dl><form method="POST" action="{{ route('driver.requests.decide',$request) }}">@csrf @include('pricing.driver-commitment')<button name="decision" value="accept" class="accept" data-ar="قبول الطلب" data-en="Accept Request">قبول الطلب</button><button name="decision" value="reject" class="reject" data-ar="رفض الطلب" data-en="Reject Request">رفض الطلب</button></form></article>@empty<div class="empty-state" data-ar="لا توجد طلبات معلقة." data-en="No pending requests.">لا توجد طلبات معلقة.</div>@endforelse

@elseif($page==='active')
@include('driver.partials.active-subscriptions')

@elseif($page==='payments')
@include('driver.partials.payments')

@elseif($page==='messages')
<div class="messages-shell make-messages driver-messages" data-live-chat data-chat-state-url="{{ route('activity.chat') }}" data-chat-base-url="{{ route('driver.page','messages') }}" data-selected-conversation="{{ $selected['student']->id ?? '' }}">
<aside><header><span data-ar="المحادثات" data-en="Conversations">المحادثات</span>@include('partials.chat-start',['chatBase'=>route('driver.page','messages')])</header><div data-conversation-list>
@forelse($conversations as $conversation)
<a class="conversation-link {{ $selected && $selected['student']->id===$conversation['student']->id?'active':'' }}" href="{{ route('driver.page',['page'=>'messages','conversation'=>$conversation['student']->id]) }}" data-conversation-id="{{ $conversation['student']->id }}"><span class="avatar"><i data-lucide="user"></i></span><div><strong data-ar="{{ $conversation['student']->name ?: $conversation['student']->name }}" data-en="{{ $conversation['student']->name }}">{{ $conversation['student']->name ?: $conversation['student']->name }}</strong><small dir="auto">{{ $conversation['last']->body }}</small></div>@if($conversation['messages']->where('receiver_id',auth()->id())->whereNull('read_at')->count())<span class="chat-unread">{{ $conversation['messages']->where('receiver_id',auth()->id())->whereNull('read_at')->count() }}</span>@endif</a>
@empty<p class="chat-empty" data-ar="لا توجد محادثات بعد." data-en="No conversations yet.">لا توجد محادثات بعد.</p>
@endforelse
</div></aside>
<section>@if($selected)<header class="chat-driver-header"><span class="avatar"><i data-lucide="user"></i></span><strong data-ar="{{ $selected['student']->name ?: $selected['student']->name }}" data-en="{{ $selected['student']->name }}">{{ $selected['student']->name ?: $selected['student']->name }}</strong>@include('partials.chat-close',['chatCloseUrl'=>route('driver.page','messages')])</header><div class="chat-messages" data-chat-messages>@foreach($selected['messages'] as $message)<div class="chat-bubble {{ $message->sender_id===auth()->id()?'sent':'received' }}"><div dir="auto">{{ $message->body }}</div><time>{{ $message->created_at->format('g:i A') }}</time></div>@endforeach</div><form class="chat-composer" method="POST" action="{{ route('driver.messages.store') }}">@csrf<input type="hidden" name="receiver_id" value="{{ $selected['student']->id }}"><input name="body" required maxlength="5000" autocomplete="off" data-placeholder-ar="اكتب رسالة..." data-placeholder-en="Type a message..." placeholder="اكتب رسالة..."><button type="submit" aria-label="Send message"><i data-lucide="send"></i></button></form>@else<div class="chat-empty"><i data-lucide="message-square"></i><p data-ar="اختر محادثة من القائمة أو ابدأ محادثة جديدة." data-en="Select a conversation or start a new chat.">اختر محادثة من القائمة أو ابدأ محادثة جديدة.</p></div>@endif</section></div>

@elseif($page==='notifications')
<div class="driver-notification-list" data-notifications data-notification-read-url="{{ route('activity.notifications.read') }}"><div class="notification-toolbar"><button type="button" data-mark-all data-ar="تحديد الكل كمقروء" data-en="Mark all as read">تحديد الكل كمقروء</button></div>
@forelse($notifications as $notification)
<article class="driver-notification {{ $notification->read_at?'':'unread' }}"><span><i data-lucide="{{ str_contains(strtolower($notification->title),'payment')?'credit-card':(str_contains(strtolower($notification->title),'review')?'star':'users') }}"></i></span><div><strong data-ar="{{ $notification->localized('title','ar') }}" data-en="{{ $notification->localized('title','en') }}">{{ $notification->title }}</strong><p data-ar="{{ $notification->localized('body','ar') }}" data-en="{{ $notification->localized('body','en') }}">{{ $notification->body }}</p>@if(!$notification->read_at)<button type="button" data-mark-read data-notification-id="{{ $notification->id }}" data-ar="تحديد كمقروء" data-en="Mark as read">تحديد كمقروء</button>@endif</div><small data-ar="{{ $notification->created_at->copy()->locale('ar')->diffForHumans() }}" data-en="{{ $notification->created_at->copy()->locale('en')->diffForHumans() }}">{{ $notification->created_at->copy()->locale('ar')->diffForHumans() }}</small></article>
@empty<div class="empty-state" data-ar="لا توجد إشعارات." data-en="No notifications.">لا توجد إشعارات.</div>@endforelse
</div>

@elseif($page==='ratings')
<article class="driver-card rating-summary"><div><strong>{{ $driver->rating }}</strong><span class="stars">★★★★★</span><small>{{ $driver->reviews_count }} <span data-ar="تقييم" data-en="reviews">تقييم</span></small></div><section>
@foreach(range(5,1) as $star)
@php
    $count = $reviews->where('rating', $star)->count();
    $pct = $reviews->count() ? round($count / $reviews->count() * 100) : 0;
@endphp
<div><span>{{ $star }}</span><b>★</b><i><span style="width:{{ $pct }}%"></span></i><small>{{ $count }}</small></div>
@endforeach
</section></article>
@foreach($reviews as $review)
<article class="driver-card review-row"><header><div><strong data-ar="{{ $review->student->user->name }}" data-en="{{ $review->student->user->name }}">{{ $review->student->user->name }}</strong><span>{{ str_repeat('★',$review->rating) }}{{ str_repeat('☆',5-$review->rating) }}</span></div><small>{{ $review->created_at->format('M j, Y') }}</small></header><p>{{ $review->comment }}</p></article>
@endforeach

@elseif($page==='history')
@forelse($subscriptions->whereIn('status',['completed','cancelled']) as $subscription)<article class="driver-card history-card"><header><div><strong>{{ $subscription->reference }} · <span data-ar="{{ $subscription->student->user->name }}" data-en="{{ $subscription->student->user->name }}">{{ $subscription->student->user->name }}</span></strong><small>@include('pricing.period-label',['periodStart'=>$subscription->start_date,'periodEnd'=>$subscription->end_date])</small></div>@include('student.partials.status',['status'=>$subscription->status==='completed'?($subscription->payment?->status??'completed'):$subscription->status])</header><dl><div><dt data-ar="المبلغ" data-en="Amount">المبلغ</dt><dd>{{ number_format($subscription->monthly_price) }} SAR</dd></div><div><dt data-ar="طريقة الدفع" data-en="Payment Method">طريقة الدفع</dt><dd>{{ $subscription->payment_method }}</dd></div><div><dt data-ar="المرجع" data-en="Reference">المرجع</dt><dd>{{ $subscription->reference }}</dd></div></dl></article>@empty<div class="empty-state" data-ar="&#1604;&#1575; &#1610;&#1608;&#1580;&#1583; &#1587;&#1580;&#1604; &#1581;&#1580;&#1608;&#1586;&#1575;&#1578;." data-en="No booking history.">&#1604;&#1575; &#1610;&#1608;&#1580;&#1583; &#1587;&#1580;&#1604; &#1581;&#1580;&#1608;&#1586;&#1575;&#1578;.</div>@endforelse

@elseif($page==='emergency')
@include('emergency.driver')
@endif
</div>@endsection
