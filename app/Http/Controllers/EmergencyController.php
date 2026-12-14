<?php
namespace App\Http\Controllers;
use App\Models\DriverUnavailabilityReport;
use App\Services\EmergencyReplacement;
use Illuminate\Http\Request;
class EmergencyController extends Controller
{
    public function cancel(Request $request, DriverUnavailabilityReport $report, EmergencyReplacement $service)
    {
        abort_unless($report->driver_id===$request->user()->driver?->id,403);
        $request->validate(['confirm_original_service'=>['accepted']]);
        $service->cancel($report,$request->user()->driver);
        return redirect()->route('driver.page',['page'=>'emergency','tab'=>'history'])->with('success',[
            'ar'=>'أُلغي البلاغ لجميع المتأثرات وأُشعرن بأنك ستنفذ الرحلة الأصلية. حُفظ البلاغ في السجل السابق.',
            'en'=>'Report cancelled for all affected students. They were notified that you will operate the original trip. The report is in Previous reports.']);
    }

    public function respond(Request $request, DriverUnavailabilityReport $report, EmergencyReplacement $service)
    {
        $data=$request->validate(['decision'=>['required','in:accept,decline,withdraw,undo_decline']]);
        $result=$service->respond($report,$request->user()->driver,$data['decision']);
        if ($request->expectsJson()) return response()->json(['saved'=>true,'result'=>$result]);
        if ($result['expired'] || $result['reason']) return redirect()->route('driver.page',['page'=>'emergency','tab'=>'covers'])->with('success',[
            'ar'=>'لم تتأكد التغطية: انتهت المهلة أو لم تعد بيانات الرحلة ملائمة. أُعيد البحث عن بديل.',
            'en'=>'Coverage was not confirmed: the offer expired or the trip no longer matches. A new replacement search was made.']);
        return redirect()->route('driver.page',['page'=>'emergency','tab'=>'covers'])->with('success',['ar'=>'تم تسجيل الرد وتحديث حالة التغطية.','en'=>'Response saved. Coverage status updated.']);
    }
    public function search(DriverUnavailabilityReport $report, EmergencyReplacement $service)
    {
        $service->search($report);
        return back()->with('success',['ar'=>'اكتمل البحث. راجع الحالة الحالية؛ العرض لا يعني تأكيد التغطية.','en'=>'Search completed. See current status; an offer is not confirmed coverage.']);
    }
    public function settle(Request $request, DriverUnavailabilityReport $report, EmergencyReplacement $service)
    {
        $data=$request->validate(['method'=>['required','in:credit,refund'],'note'=>['required','string','min:5','max:1000'],'settlement_confirmed'=>['accepted']]);
        $service->settle($report,$data['method'],$data['note']);
        return back()->with('success',['ar'=>'تم توثيق التسوية. لم ينفذ الموقع تحويلًا ماليًا.','en'=>'Settlement recorded. No transfer was executed by the website.']);
    }
}
