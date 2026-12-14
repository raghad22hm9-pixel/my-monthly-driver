<dl>
<div><dt data-ar="المبلغ المستحق للفترة" data-en="Total due for the period">المبلغ المستحق للفترة</dt><dd>{{ number_format($payment->amount,2) }} SAR</dd></div>
<div><dt data-ar="المبلغ المستلم" data-en="Amount received">المبلغ المستلم</dt><dd>{{ number_format($payment->received,2) }} SAR</dd></div>
<div><dt data-ar="المبلغ المتبقي" data-en="Remaining balance">المبلغ المتبقي</dt><dd>{{ number_format($payment->remaining,2) }} SAR</dd></div>
<div><dt data-ar="طريقة الدفع" data-en="Payment method">طريقة الدفع</dt><dd data-ar="{{ $payment->method==='cash'?'نقدًا':'تحويل بنكي' }}" data-en="{{ $payment->method==='cash'?'Cash':'Bank transfer' }}">{{ $payment->method==='cash'?'نقدًا':'تحويل بنكي' }}</dd></div>
</dl>
