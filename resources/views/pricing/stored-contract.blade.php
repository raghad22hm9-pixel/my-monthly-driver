@if($subscription->pricing_snapshot)
<div class="ai-stored-contract">
    <span data-ar="السعر الشهري الثابت:" data-en="Fixed monthly price:">السعر الشهري الثابت:</span> <b>{{ number_format($subscription->monthly_price,2) }} SAR</b>
    · <span data-ar="إجمالي الفترة المتفق عليها:" data-en="Agreed period total:">إجمالي الفترة المتفق عليها:</span> <b>{{ number_format($subscription->period_amount,2) }} SAR</b>
</div>
@endif
