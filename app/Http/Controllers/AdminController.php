<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverUnavailabilityReport;
use App\Models\Notification;
use App\Models\Review;
use App\Models\Student;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $counts = [
            'students' => Student::count(), 'drivers' => Driver::count(),
            'verified' => Driver::where('verification_status', 'approved')->count(),
            'active' => Subscription::where('status', 'active')->count(),
            'pending' => Driver::where('verification_status', 'pending')->count(),
            'emergency' => DriverUnavailabilityReport::count(),
        ];
        $metrics = $this->metrics();
        $recent = Subscription::with(['student.user', 'driver.user'])->latest()->limit(4)->get();
        $pending = Driver::with(['user', 'vehicle'])->where('verification_status', 'pending')->latest()->limit(3)->get();
        return view('admin.dashboard', compact('counts', 'metrics', 'recent', 'pending'));
    }

    public function page(Request $request, string $page): View
    {
        if ($page==='emergency') app(\App\Services\EmergencyHeartbeat::class)->tick();
        $data = ['page' => $page];
        switch ($page) {
            case 'students':
                $filters=$request->validate(['search'=>['nullable','string','max:150'],'status'=>['nullable',Rule::in(['active','inactive','suspended'])],
                    'subscription'=>['nullable',Rule::in(['none','pending','accepted','active','completed','cancelled','rejected'])],'location'=>['nullable','string','max:255']]);
                $query=Student::with(['user','latestSubscription']);
                if(!empty($filters['search'])){$term='%'.trim($filters['search']).'%';$query->where(fn($q)=>$q->where('university_id','like',$term)->orWhereHas('user',fn($u)=>$u->where(fn($u)=>$u->where('name','like',$term)->orWhere('email','like',$term)->orWhere('phone','like',$term))));}
                if(!empty($filters['status']))$query->whereHas('user',fn($q)=>$q->where('status',$filters['status']));
                if(!empty($filters['location']))$query->whereHas('user',fn($q)=>$q->where('location',$filters['location']));
                if(($filters['subscription']??null)==='none')$query->whereDoesntHave('subscriptions');
                elseif(!empty($filters['subscription']))$query->whereHas('latestSubscription',fn($q)=>$q->where('status',$filters['subscription']));
                $data['students']=$query->latest('id')->paginate(10)->withQueryString();
                $data['locations']=\App\Models\User::where('role','student')->whereNotNull('location')->where('location','!=','')->distinct()->orderBy('location')->pluck('location');
                break;
            case 'drivers':
            case 'verification':
                $filters=$request->validate(['search'=>['nullable','string','max:150'],'verification'=>['nullable',Rule::in(['pending','approved','rejected'])],
                    'availability'=>['nullable',Rule::in(['available','unavailable'])],'location'=>['nullable','string','max:255'],'documents'=>['nullable',Rule::in(['complete','missing'])]]);
                $query=Driver::with(['user','vehicle']);
                if($page==='drivers')$query->withCount(['subscriptions','reviews'])->withAvg('reviews','rating');
                if(!empty($filters['search'])){$term='%'.trim($filters['search']).'%';$query->where(fn($q)=>$q->where('service_area','like',$term)
                    ->orWhereHas('user',fn($u)=>$u->where(fn($u)=>$u->where('name','like',$term)->orWhere('email','like',$term)->orWhere('phone','like',$term)))
                    ->orWhereHas('vehicle',fn($v)=>$v->where(fn($v)=>$v->where('plate_number','like',$term)->orWhere('model','like',$term))));}
                if(!empty($filters['verification']))$query->where('verification_status',$filters['verification']);
                if(!empty($filters['availability']))$query->where('is_available',$filters['availability']==='available');
                if($page==='drivers' && !empty($filters['location']))$query->where('service_area',$filters['location']);
                if(!empty($filters['documents'])){
                    $complete=fn($q)=>$q->whereNotNull('id_document_path')->where('id_document_path','!=','')->whereNotNull('driving_license_path')->where('driving_license_path','!=','')
                        ->whereHas('vehicle',fn($v)=>$v->whereNotNull('registration_path')->where('registration_path','!=',''));
                    if($filters['documents']==='complete')$query->where($complete);else $query->whereNot($complete);
                }
                if($page==='verification')$query->orderByRaw("CASE verification_status WHEN 'pending' THEN 0 ELSE 1 END");
                $data['drivers']=$query->latest('id')->paginate(10)->withQueryString();
                $data['locations']=$page==='drivers'?Driver::whereNotNull('service_area')->where('service_area','!=','')->distinct()->orderBy('service_area')->pluck('service_area'):collect();
                break;
            case 'subscriptions':
                $filters=$request->validate(['status'=>['nullable',Rule::in(['pending','accepted','active','completed','cancelled','rejected'])],'month'=>['nullable','date_format:Y-m']]);
                $query=Subscription::with(['student.user','driver.user','driver.vehicle','payment']);
                if(!empty($filters['status']))$query->where('status',$filters['status']);
                if(!empty($filters['month'])){$month=Carbon::parse($filters['month'].'-01');$query->whereBetween('start_date',[$month->toDateString(),$month->copy()->endOfMonth()->toDateString()]);}
                $data['subscriptions']=$query->latest('id')->paginate(10)->withQueryString();
                break;
            case 'ratings':
                $data['reviews'] = Review::with(['student.user', 'driver.user'])->latest()->get();
                $data['reviewAverage'] = round((float) Review::avg('rating'), 1);
                $data['positiveCount'] = Review::where('rating', '>=', 4)->count();
                break;
            case 'emergency':
                $leaderIds=DriverUnavailabilityReport::selectRaw('MIN(id)')->groupByRaw("COALESCE(batch_id, CONCAT('legacy-', id))");
                $pages=DriverUnavailabilityReport::whereIn('id',$leaderIds)->latest('created_at')->latest('id')->paginate(5)->withQueryString();
                $batches=$pages->pluck('batch_id')->filter()->values();
                $legacyIds=$pages->whereNull('batch_id')->pluck('id');
                $reports=DriverUnavailabilityReport::with(['driver.user','subscription.student.user','subscription.schedules','backupDriver.user'])
                    ->where(fn($q)=>$q->whereIn('batch_id',$batches)->orWhereIn('id',$legacyIds))->orderBy('id')->get();
                $order=$pages->values()->mapWithKeys(fn($r,$i)=>[($r->batch_id?:'legacy-'.$r->id)=>$i]);
                $data['reports']=$reports->sortBy(fn($r)=>$order[$r->batch_id?:'legacy-'.$r->id])->values();
                $data['reportPages']=$pages;
                break;
            case 'reports':
                $data['metrics'] = $this->metrics();
                break;
        }
        return view(in_array($page, ['students', 'drivers', 'subscriptions', 'ratings', 'reports'], true) ? 'admin.'.$page : 'admin.page', $data);
    }

    public function review(Driver $driver): View
    {
        $driver->load(['user', 'vehicle']);
        $documentAvailability = [
            'id' => $driver->id_document_path && Storage::disk('local')->exists($driver->id_document_path),
            'license' => $driver->driving_license_path && Storage::disk('local')->exists($driver->driving_license_path),
            'registration' => $driver->vehicle?->registration_path && Storage::disk('local')->exists($driver->vehicle->registration_path),
        ];
        $canApprove = $documentAvailability['id'] && $documentAvailability['license'];
        return view('admin.review', compact('driver', 'documentAvailability', 'canApprove'));
    }

    public function verificationDocument(Driver $driver, string $document)
    {
        $path = match ($document) {
            'id' => $driver->id_document_path,
            'license' => $driver->driving_license_path,
            'registration' => $driver->vehicle?->registration_path,
            default => abort(404),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path);
    }

    public function decideVerification(Request $request, Driver $driver)
    {
        $input = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('decision') === 'rejected')],
        ]);
        if ($driver->verification_status !== 'pending') return back()->withErrors(['decision' => 'This driver has already been reviewed.']);
        if ($input['decision'] === 'approved' && (!$driver->id_document_path || !$driver->driving_license_path || !Storage::disk('local')->exists($driver->id_document_path) || !Storage::disk('local')->exists($driver->driving_license_path))) {
            return back()->withErrors(['decision' => 'Both identity and driving license documents are required to approve a driver.']);
        }
        DB::transaction(function () use ($driver, $input) {
            $driver->update(['verification_status' => $input['decision'], 'verification_note' => $input['note'] ?? null, 'verified_at' => now()]);
            $this->notify($driver->user_id, $input['decision'] === 'approved' ? 'Account verified' : 'Verification rejected', $input['decision'] === 'approved' ? 'Your driver account has been approved.' : 'Your verification was rejected: '.$input['note']);
        });
        return redirect()->route('admin.page', 'verification')->with('success', 'Verification decision saved.');
    }

    public function assignBackup(Request $request, DriverUnavailabilityReport $report)
    {
        $input=$request->validate(['backup_driver_id'=>['required','exists:drivers,id']]);
        app(\App\Services\EmergencyReplacement::class)->search($report,(int)$input['backup_driver_id']);
        return back()->with('success', ['ar'=>'أرسل العرض للسائق. التغطية تنتظر قبوله.', 'en'=>'Offer sent. Coverage awaits driver acceptance.']);
    }

    private function metrics(): array
    {
        $current = $this->monthlyMetrics(now()->startOfMonth());
        $previous = $this->monthlyMetrics(now()->subMonthNoOverflow()->startOfMonth());
        $definitions = [
            ['Booking Success Rate', '#1B8A8F'],
            ['Cancellation Rate', '#DC2626'],
            ['Avg Driver Response Time', '#2563EB'],
            ['User Satisfaction Rate', '#16A34A'],
            ['Emergency Replacement Success', '#8B5CF6'],
            ['AI Pricing Acceptance', '#D97706'],
        ];
        return collect($definitions)->map(fn ($definition, $index) => [
            'label' => $definition[0], 'color' => $definition[1],
            'value' => $current[$index], 'previous' => $previous[$index],
            'delta' => $current[$index] - $previous[$index],
        ])->all();
    }

    private function monthlyMetrics(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $subscriptions=Subscription::whereBetween('start_date',[$start->toDateString(),$end->toDateString()])->selectRaw("COUNT(*) AS total,
            SUM(status IN ('accepted','active','completed')) AS successful, SUM(status='cancelled') AS cancelled,
            SUM(pricing_snapshot IS NOT NULL AND pricing_snapshot <> 'null' AND status IN ('accepted','active','completed','cancelled','rejected')) AS decided,
            SUM(pricing_snapshot IS NOT NULL AND pricing_snapshot <> 'null' AND status IN ('accepted','active','completed')) AS ai_accepted")->first();
        $reviews=Review::whereBetween('created_at',[$start,$end])->selectRaw('COUNT(*) AS total, SUM(rating >= 4) AS positive')->first();
        $emergencies=DriverUnavailabilityReport::whereBetween('unavailable_date',[$start->toDateString(),$end->toDateString()])->selectRaw('COUNT(*) AS total, SUM(backup_driver_id IS NOT NULL) AS assigned')->first();
        $responses=Subscription::whereBetween('responded_at',[$start,$end])->selectRaw('COUNT(*) AS total, SUM(TIMESTAMPDIFF(SECOND,created_at,responded_at) <= 14400) AS prompt')->first();
        $rate=fn($part,$whole)=>$whole?(int)round($part*100/$whole):0;
        return [$rate($subscriptions->successful,$subscriptions->total),$rate($subscriptions->cancelled,$subscriptions->total),
            $rate($responses->prompt,$responses->total),$rate($reviews->positive,$reviews->total),$rate($emergencies->assigned,$emergencies->total),
            $rate($subscriptions->ai_accepted,$subscriptions->decided)];
    }

    private function notify(int $userId, string $title, string $body): void
    {
        Notification::create(['user_id' => $userId, 'title' => $title, 'body' => $body]);
    }
}
