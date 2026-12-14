<?php
namespace App\Http\Controllers;

use App\Support\PageSession;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function status(Request $request)
    {
        return response()->json(['context'=>PageSession::context($request),'authenticated'=>(bool)$request->user()])
            ->header('Cache-Control','private, no-store');
    }
    public function changed(Request $request)
    {
        $request->session()->forget('url.intended');
        $notice=$request->user()
            ? ['ar'=>'تغيّر الحساب المسجل. تم نقلك إلى لوحة حسابك الحالي. لم تُرسل بيانات النموذج القديم.',
               'en'=>'The signed-in account changed. You are now in your current account dashboard. The old form was not submitted.']
            : ['ar'=>'انتهت جلسة الدخول أو سُجّل الخروج من تبويب آخر. سجّل الدخول للمتابعة. لم تُرسل بيانات النموذج القديم.',
               'en'=>'Your session ended or you signed out in another tab. Sign in to continue. The old form was not submitted.'];
        return redirect()->route($request->user()?->dashboardRoute()??'login')->with('info',$notice);
    }
}
