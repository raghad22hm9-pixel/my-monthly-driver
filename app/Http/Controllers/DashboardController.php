<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function student(Request $request): View
    {
        $student = $request->user()->student;
        $activeSubscriptions = $student ? Subscription::with(['driver.user','payment','schedules'])->where('student_id',$student->id)->whereIn('status',['accepted','active'])->latest('start_date')->get() : collect();
        $activeSubscriptionCount = $activeSubscriptions->count();
        $selected = \App\Support\NextTrip::select($activeSubscriptions);
        $activeSubscription = $selected['subscription'];
        $nextTrip = $selected['trip'];
        $notifications = $request->user()->notifications()->latest()->take(4)->get();
        $pendingRequests = $student?->subscriptions()->where('status', 'pending')->count() ?? 0;
        return view('dashboards.student', compact('activeSubscription','activeSubscriptionCount','nextTrip','notifications','pendingRequests'));
    }
    public function driver(): View { return view('dashboards.driver'); }
    public function admin(): View { return view('dashboards.admin'); }
}
