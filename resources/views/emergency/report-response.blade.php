<section class="report-response-footer">
    <div><span class="report-response-icon"><i data-lucide="route" aria-hidden="true"></i></span><p data-ar="قبولك يؤكد تنفيذ رحلة الذهاب والعودة لجميع الطالبات في الموعد الموضح." data-en="Accepting confirms round-trip transport for all students at the displayed times.">قبولك يؤكد تنفيذ رحلة الذهاب والعودة لجميع الطالبات في الموعد الموضح.</p></div>
    <form method="POST" action="{{ route('driver.emergency.respond',$case) }}" data-cover-confirm>@csrf
        <button class="btn btn-primary" name="decision" value="accept"><i data-lucide="check" aria-hidden="true"></i><span data-ar="قبول تغطية الرحلة" data-en="Accept trip coverage">قبول تغطية الرحلة</span></button>
        @if($pendingInvitation)<button class="btn btn-outline" name="decision" value="decline" data-ar="لا أستطيع التغطية" data-en="Decline coverage">لا أستطيع التغطية</button>@endif
    </form>
</section>
