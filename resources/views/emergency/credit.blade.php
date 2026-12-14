@if($ledger->credit_amount!==null)
<div class="emergency-ledger">
@if(auth()->user()->role==='admin')<strong>{{ $ledger->subscription->student->user->name }}</strong>@endif
<p class="emergency-credit"><span data-ar="تعويض الرحلة" data-en="Trip credit">تعويض الرحلة</span>: <bdi dir="ltr">{{ number_format($ledger->credit_amount,2) }} SAR</bdi> · <span data-ar="{{ match($ledger->credit_status){'settled'=>'تسوية موثقة','voided'=>'أُلغي باستعادة الرحلة الأصلية',default=>'قيد مراجعة الإدارة، لم يُصرف'} }}" data-en="{{ match($ledger->credit_status){'settled'=>'Settlement recorded','voided'=>'Voided: original trip restored',default=>'Pending administration review, not paid'} }}">{{ match($ledger->credit_status){'settled'=>'تسوية موثقة','voided'=>'أُلغي باستعادة الرحلة الأصلية',default=>'قيد مراجعة الإدارة، لم يُصرف'} }}</span></p>
@if($ledger->credit_note)<p>{{ $ledger->credit_note }}</p>@endif
@if(auth()->user()->role==='admin' && $ledger->status==='unavailable' && $ledger->credit_status==='pending' && $ledger->unavailable_date->copy()->endOfDay()->isPast())
<details class="emergency-settlement"><summary data-ar="توثيق تسوية التعويض" data-en="Record credit settlement">توثيق تسوية التعويض</summary>@include('emergency.settlement-form')</details>@endif</div>@endif
