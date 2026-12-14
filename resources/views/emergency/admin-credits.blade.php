@php($credits=$members->filter(fn($r)=>$r->credit_amount!==null))
<details class="admin-trip-credits">
<summary><span><i data-lucide="receipt-text" aria-hidden="true"></i><span data-ar="تسويات الرحلة" data-en="Trip settlements">تسويات الرحلة</span><b>{{ $credits->count() }}</b></span><strong><bdi dir="ltr">{{ number_format($credits->where('credit_status','!=','voided')->sum('credit_amount'),2) }} SAR</bdi></strong></summary>
<div class="admin-trip-credits-body">
<p data-ar="المبالغ أدناه للمراجعة، ولا تعني صرف تعويض. توثيق التسوية متاح بعد انتهاء يوم الرحلة، عند تنفيذها فعليًا خارج الموقع." data-en="These amounts are for review and do not indicate a payout. Record a settlement after the service day ends, once it has actually been completed outside the website.">المبالغ أدناه للمراجعة، ولا تعني صرف تعويض. توثيق التسوية متاح بعد انتهاء يوم الرحلة، عند تنفيذها فعليًا خارج الموقع.</p>
<div class="admin-credit-scroll"><table><thead><tr><th data-ar="الطالبة" data-en="Student">الطالبة</th><th data-ar="مبلغ التسوية" data-en="Credit amount">مبلغ التسوية</th><th data-ar="الحالة" data-en="Status">الحالة</th><th data-ar="الإجراء" data-en="Action">الإجراء</th></tr></thead><tbody>
@foreach($credits as $ledger)<tr>
<td><strong>{{ $ledger->subscription->student->user->name }}</strong></td><td><bdi dir="ltr">{{ number_format($ledger->credit_amount,2) }} SAR</bdi></td>
<td><span class="credit-state credit-state-{{ $ledger->credit_status }}" data-ar="{{ match($ledger->credit_status){'settled'=>'تسوية موثقة','voided'=>'ملغاة',default=>'قيد المراجعة'} }}" data-en="{{ match($ledger->credit_status){'settled'=>'Settlement recorded','voided'=>'Voided',default=>'Pending review'} }}">{{ match($ledger->credit_status){'settled'=>'تسوية موثقة','voided'=>'ملغاة',default=>'قيد المراجعة'} }}</span></td>
<td>
@if($ledger->status==='unavailable' && $ledger->credit_status==='pending' && $ledger->unavailable_date->copy()->endOfDay()->isPast())
<details class="emergency-settlement"><summary data-ar="توثيق التسوية" data-en="Record settlement">توثيق التسوية</summary>@include('emergency.settlement-form')</details>
@elseif($ledger->credit_note)<details class="credit-note-details"><summary data-ar="عرض المرجع" data-en="View reference">عرض المرجع</summary><p>{{ $ledger->credit_note }}</p></details>
@else<span>—</span>@endif
</td></tr>@endforeach
</tbody></table></div></div></details>
