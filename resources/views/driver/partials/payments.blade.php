@php
    $due=$payments->filter(fn($p)=>$p->remaining>0);
    $history=$payments->filter(fn($p)=>$p->received>0 || in_array($p->review_status,['accepted','rejected']));
@endphp
<div class="payment-summary">
    <article class="teal"><span data-ar="إجمالي المستلم" data-en="Total received">إجمالي المستلم</span><strong>{{ number_format($payments->sum('received'),2) }} SAR</strong></article>
    <article class="amber"><span data-ar="المتبقي للتحصيل" data-en="Remaining balance">المتبقي للتحصيل</span><strong>{{ number_format($payments->sum('remaining'),2) }} SAR</strong></article>
    <article class="blue"><span data-ar="قيد المراجعة" data-en="Under review">قيد المراجعة</span><strong>{{ $payments->where('review_status','under_review')->count() }}</strong></article>
    <article><span data-ar="مدفوع جزئيًا" data-en="Partially paid">مدفوع جزئيًا</span><strong>{{ $due->filter(fn($p)=>$p->received>0)->count() }}</strong></article>
</div>
<div class="driver-tabs"><button class="active" data-driver-tab="requests" data-ar="طلبات الدفع والمستحقات" data-en="Payment requests & dues">طلبات الدفع والمستحقات</button><button data-driver-tab="history" data-ar="سجل الدفع" data-en="Payment History">سجل الدفع</button></div>
<div data-driver-panel="requests">
@forelse($due as $payment)
<article class="driver-card payment-request">
    <header><span><i data-lucide="user"></i></span><div style="display:flex;align-items:baseline;flex-wrap:wrap;column-gap:16px;row-gap:6px"><strong>{{ $payment->subscription->student->user->name }}</strong><small>@include('pricing.period-label',['periodStart'=>$payment->subscription->start_date,'periodEnd'=>$payment->subscription->end_date])</small></div></header>
    @include('driver.partials.payment-amounts')
    @if($payment->review_status==='under_review')
        <p data-ar="أرسلت الطالبة تأكيد الدفع؛ تحقق من الاستلام قبل القبول." data-en="The student submitted a payment claim; verify receipt before accepting.">أرسلت الطالبة تأكيد الدفع؛ تحقق من الاستلام قبل القبول.</p>
        @if($payment->receipt_path)<a href="{{ route('driver.payments.receipt',$payment) }}" target="_blank" rel="noopener" data-ar="عرض الإيصال" data-en="View receipt">عرض الإيصال</a>@endif
        <form method="POST" action="{{ route('driver.payments.decide',$payment) }}">@csrf
            <label><span data-ar="المبلغ المستلم في هذه الدفعة" data-en="Amount received in this payment">المبلغ المستلم في هذه الدفعة</span><input type="number" name="received_amount" value="{{ $payment->remaining }}" min="0.01" max="{{ $payment->remaining }}" step="0.01" required></label>
            <button name="decision" value="accept" class="accept" data-ar="تأكيد المبلغ المستلم" data-en="Confirm received amount">تأكيد المبلغ المستلم</button><button name="decision" value="reject" class="reject" formnovalidate data-ar="رفض الطلب" data-en="Reject claim">رفض الطلب</button>
        </form>
    @elseif($payment->review_status==='rejected')
        <p data-ar="رُفض طلب الدفع؛ بانتظار تأكيد جديد من الطالبة." data-en="Payment claim rejected; awaiting a new student submission.">رُفض طلب الدفع؛ بانتظار تأكيد جديد من الطالبة.</p>
    @else
        <p data-ar="بانتظار إرسال تأكيد دفع المبلغ المتبقي من الطالبة." data-en="Awaiting the student's payment confirmation for the remaining balance.">بانتظار إرسال تأكيد دفع المبلغ المتبقي من الطالبة.</p>
    @endif
</article>
@empty<div class="empty-state" data-ar="لا توجد مبالغ متبقية أو طلبات دفع معلقة." data-en="No outstanding balances or pending payment requests.">لا توجد مبالغ متبقية أو طلبات دفع معلقة.</div>@endforelse
</div>
<div data-driver-panel="history" hidden>
<article class="driver-card table-card" style="overflow-x:auto"><table><thead><tr>
@foreach([['الطالبة','Student'],['الفترة','Period'],['المستحق','Total due'],['المستلم','Received'],['المتبقي','Remaining'],['الطريقة','Method'],['الحالة','Status']] as [$ar,$en])<th data-ar="{{ $ar }}" data-en="{{ $en }}">{{ $ar }}</th>@endforeach
</tr></thead><tbody>
@forelse($history as $payment)<tr>
<td>{{ $payment->subscription->student->user->name }}</td><td>@include('pricing.period-label',['periodStart'=>$payment->subscription->start_date,'periodEnd'=>$payment->subscription->end_date])</td>
<td>{{ number_format($payment->amount,2) }} SAR</td><td>{{ number_format($payment->received,2) }} SAR</td><td>{{ number_format($payment->remaining,2) }} SAR</td>
<td data-ar="{{ $payment->method==='cash'?'نقدًا':'تحويل بنكي' }}" data-en="{{ $payment->method==='cash'?'Cash':'Bank transfer' }}">{{ $payment->method==='cash'?'نقدًا':'تحويل بنكي' }}</td>
<td>@if($payment->remaining<=0)@include('student.partials.status',['status'=>'paid'])@elseif($payment->received>0)<span data-ar="مدفوع جزئيًا" data-en="Partially paid">مدفوع جزئيًا</span>@else @include('student.partials.status',['status'=>'rejected'])@endif</td>
</tr>@empty<tr><td colspan="7" data-ar="لا يوجد سجل دفع بعد." data-en="No payment history yet.">لا يوجد سجل دفع بعد.</td></tr>@endforelse
</tbody></table></article></div>
