@php
    $reviewRecord = $reviewSubscription ?? $subscriptions->firstWhere('status','completed');
    $existingReview = $reviewRecord?->review;
@endphp
@if($reviewRecord)
<div class="review-card student-card" @if(!$existingReview) data-review-form @endif>
    
    @if(!$existingReview)<form method="POST" action="{{ route('student.reviews.store',$reviewRecord) }}">@csrf<input type="hidden" name="rating" value="" data-rating-value>@endif
    <div class="review-driver"><img src="{{ $reviewRecord->driver->profile_photo_url }}" alt=""><div><strong data-ar="{{ $reviewRecord->driver->user->name }}" data-en="{{ $reviewRecord->driver->user->name }}">{{ $reviewRecord->driver->user->name }}</strong><span data-ar="{{ $reviewRecord->driver->vehicle_model }} · {{ $reviewRecord->driver->vehicle_year }}" data-en="{{ $reviewRecord->driver->vehicle_model }} · {{ $reviewRecord->driver->vehicle_year }}">{{ $reviewRecord->driver->vehicle_model }} · {{ $reviewRecord->driver->vehicle_year }}</span><small data-date-start="{{ $reviewRecord->start_date->toDateString() }}" data-date-end="{{ $reviewRecord->end_date->toDateString() }}">{{ $reviewRecord->start_date->format('Y-m-d') }} – {{ $reviewRecord->end_date->format('Y-m-d') }}</small></div></div>
    <div class="review-body"><h2 data-ar="كيف كانت خدمتك الشهرية مع هذا السائق؟" data-en="How was your monthly service with this driver?">كيف كانت خدمتك الشهرية مع هذا السائق؟</h2>
    <div class="rating-stars">@for($i=1;$i<=5;$i++)<button type="button" data-rating-star="{{ $i }}" class="{{ $existingReview && $i <= $existingReview->rating ? 'active' : '' }}" aria-label="{{ $i }} / 5" @disabled($existingReview)><i data-lucide="star"></i></button>@endfor</div><p data-rating-label></p>
    <label for="review-comment" data-ar="تعليق (اختياري)" data-en="Comment (optional)">تعليق (اختياري)</label><textarea id="review-comment" name="comment" @readonly($existingReview) data-placeholder-ar="شارك تجربتك..." data-placeholder-en="Share your experience..." placeholder="شارك تجربتك...">{{ old('comment',$existingReview?->comment) }}</textarea>
    <button type="{{ $existingReview ? 'button' : 'submit' }}" class="btn btn-primary btn-block" disabled @if(!$existingReview) data-review-submit @endif data-ar="{{ $existingReview ? 'تم إرسال التقييم' : 'إرسال التقييم' }}" data-en="{{ $existingReview ? 'Review submitted' : 'Submit Review' }}">{{ $existingReview ? 'تم إرسال التقييم' : 'إرسال التقييم' }}</button></div>
    @if(!$existingReview)</form>@endif
</div>
@else
<div class="empty-state"><i data-lucide="star"></i><h2 data-ar="لا يوجد اشتراك مكتمل للتقييم" data-en="No completed subscription to review">لا يوجد اشتراك مكتمل للتقييم</h2></div>
@endif
