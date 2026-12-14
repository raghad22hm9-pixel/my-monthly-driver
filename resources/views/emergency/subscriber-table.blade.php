@php
    $weekAr=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
    $weekEn=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
@endphp
<div id="emergency-students-{{ $case->id }}" class="report-students-panel" hidden>
    <h3><i data-lucide="users" aria-hidden="true"></i><span data-ar="قائمة المشتركات المتأثرات" data-en="Affected subscribers">قائمة المشتركات المتأثرات</span> ({{ $members->count() }})</h3>
    <div class="report-students-scroll"><table class="report-students-table"><thead><tr>
        <th data-ar="الطالبة" data-en="Student">الطالبة</th><th data-ar="رقم الاشتراك" data-en="Subscription reference">رقم الاشتراك</th><th data-ar="الحي / المنطقة" data-en="District / area">الحي / المنطقة</th><th data-ar="أيام الخدمة" data-en="Service days">أيام الخدمة</th>
    </tr></thead><tbody>
    @foreach($members as $member)
        @php
            $weekdays=$member->subscription->schedules->where('is_enabled',true)->pluck('day_of_week')->unique()->sort()->values();
            $consecutive=$weekdays->count()>1 && $weekdays->last()-$weekdays->first()+1===$weekdays->count();
            $serviceAr=$consecutive?$weekAr[$weekdays->first()].' – '.$weekAr[$weekdays->last()]:$weekdays->map(fn($day)=>$weekAr[$day])->implode('، ');
            $serviceEn=$consecutive?$weekEn[$weekdays->first()].' – '.$weekEn[$weekdays->last()]:$weekdays->map(fn($day)=>$weekEn[$day])->implode(', ');
        @endphp
        <tr @if($loop->index>=5) data-emergency-extra-student hidden @endif>
            <td><span class="report-student-name"><span class="report-student-avatar"><i data-lucide="user-round" aria-hidden="true"></i></span><strong>{{ $member->subscription->student->user->name }}</strong></span></td>
            <td><bdi>{{ $member->subscription->reference }}</bdi></td><td>{{ $member->subscription->pickup_location }}</td>
            <td data-ar="{{ $serviceAr ?: '—' }}" data-en="{{ $serviceEn ?: '—' }}">{{ $serviceAr ?: '—' }}</td>
        </tr>
    @endforeach
    </tbody></table></div>
    @if($members->count()>5)<button type="button" class="btn btn-outline report-students-all" data-emergency-view-all aria-expanded="false"><i data-lucide="list" aria-hidden="true"></i><span data-emergency-open-label data-ar="عرض جميع المشتركات" data-en="View all subscribers">عرض جميع المشتركات</span><span data-emergency-close-label hidden data-ar="عرض أقل" data-en="Show fewer">عرض أقل</span> ({{ $members->count() }})</button>@endif
</div>
