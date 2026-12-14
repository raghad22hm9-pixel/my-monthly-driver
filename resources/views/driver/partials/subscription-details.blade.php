<button type="button" class="subscriber-message" data-subscription-open="subscription-details-{{ $subscription->id }}"><i data-lucide="eye" aria-hidden="true"></i><span data-ar="عرض التفاصيل" data-en="View details">عرض التفاصيل</span></button>
<dialog class="subscription-details-dialog" id="subscription-details-{{ $subscription->id }}">
<header><h2 data-ar="تفاصيل الاشتراك" data-en="Subscription details">تفاصيل الاشتراك</h2><button type="button" data-subscription-close aria-label="Close"><i data-lucide="x" aria-hidden="true"></i></button></header>
<strong>{{ $subscription->student->user->name }}</strong><p>{{ $subscription->reference }}</p>
<p>{{ $subscription->pickup_location }} · {{ $subscription->dropoff_location }}</p>
@include('driver.partials.subscription-summary')
<div class="subscription-daily-details">@include('pricing.schedule-label')</div>
<footer>@include('student.partials.status',['status'=>$subscription->status]) @include('driver.partials.subscriber-message',['subscriber'=>$subscription])</footer>
</dialog>
