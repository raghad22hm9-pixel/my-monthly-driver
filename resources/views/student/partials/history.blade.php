<article class="student-card table-card booking-table"><table><thead><tr>
@foreach([['السائق','Driver'],['الفترة','Period'],['السعر','Price'],['الحالة','Status'],['الدفع','Payment'],['التقييم','Rating'],['إجراء','Action']] as $heading)
<th data-ar="{{ $heading[0] }}" data-en="{{ $heading[1] }}">{{ $heading[0] }}</th>
@endforeach
</tr></thead><tbody>
@forelse($subscriptions as $subscription)
<tr><td><div class="history-driver"><img loading="lazy" decoding="async" src="{{ $subscription->driver->profile_photo_url }}" alt=""><strong data-ar="{{ $subscription->driver->user->name }}" data-en="{{ $subscription->driver->user->name }}">{{ $subscription->driver->user->name }}</strong></div></td>
<td><span data-date-start="{{ $subscription->start_date->toDateString() }}" data-date-end="{{ $subscription->end_date->toDateString() }}">{{ $subscription->start_date->format('Y-m-d') }} – {{ $subscription->end_date->format('Y-m-d') }}</span></td><td><b>{{ number_format($subscription->monthly_price) }} SAR</b></td>
<td>@include('student.partials.status',['status'=>$subscription->status])</td><td>@include('student.partials.status',['status'=>$subscription->payment?->status])</td>
<td>@if($subscription->review)<span class="history-stars" aria-label="{{ $subscription->review->rating }}/5">@for($star=1;$star<=5;$star++)<i data-lucide="star" class="{{ $star<=$subscription->review->rating?'filled':'' }}"></i>@endfor</span>@elseif($subscription->status==='completed')<a href="{{ route('student.page','reviews') }}" data-ar="قيّم" data-en="Rate">قيّم</a>@else — @endif</td>
<td><a class="history-view" href="{{ route('student.driver.show',$subscription->driver_id) }}" data-ar="عرض" data-en="View">عرض</a></td></tr>
@empty<tr><td colspan="7" data-ar="لا يوجد سجل حجوزات." data-en="No booking history.">لا يوجد سجل حجوزات.</td></tr>@endforelse
</tbody></table></article>
