<?php

namespace App\Http\Controllers;

use App\Models\DriverAvailability;
use App\Models\DriverUnavailabilityReport;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DriverController extends Controller
{
    private const PAGES = ['profile','vehicle','verification','availability','schedule','requests','active','payments','messages','notifications','ratings','history','emergency'];

    public function dashboard(Request $request): View
    {
        return view('driver.dashboard', $this->data($request));
    }

    public function page(Request $request, string $page): View|RedirectResponse
    {
        if ($page==='emergency') app(\App\Services\EmergencyHeartbeat::class)->tick();
        abort_unless(in_array($page, self::PAGES, true), 404);
        if ($page === 'verification') {
            return redirect()->route('driver.page', 'vehicle');
        }
        return view('driver.page', $this->data($request) + ['page'=>$page]);
    }

    private function data(Request $request): array
    {
        $driver = $request->user()->driver()->with(['availabilities', 'vehicle'])->withCount('reviews')->withAvg('reviews', 'rating')->firstOrFail();
        $page=$request->route('page');
        $needsSubscriptions=!$page || in_array($page,['schedule','availability','requests','active','history','messages','emergency'],true);
        $subscriptions = $needsSubscriptions ? Subscription::with(['student.user','schedules','payment','review'])->where('driver_id',$driver->id)->latest('start_date')->get() : collect();
        $pending = $subscriptions->where('status','pending');
        $active = $subscriptions->whereIn('status',['accepted','active']);
        $tripSubscribers=$active->filter(fn($sub)=>$sub->end_date->toDateString()>=today()->toDateString())->values();
        $payments = (!$page || $page==='payments') ? Payment::with('subscription.student.user')->whereHas('subscription',fn($q)=>$q->where('driver_id',$driver->id))->latest()->get() : collect();
        $reviews = (!$page || $page==='ratings') ? $driver->reviews()->with('student.user')->latest()->get() : collect();
        $notifications = (!$page || $page==='notifications') ? $request->user()->notifications()->latest()->get() : collect();
        $conversations=collect();$chatContacts=collect();$selected=null;
        if ($page==='messages') {
        $messages = Message::with(['sender.student','receiver.student'])->where(fn($q)=>$q->where('sender_id',$request->user()->id)->orWhere('receiver_id',$request->user()->id))->oldest()->get();
        $conversations = $messages->groupBy(fn($m)=>$m->sender_id===$request->user()->id?$m->receiver_id:$m->sender_id)->map(function($thread) use ($request) {
            $last=$thread->last(); $person=$last->sender_id===$request->user()->id?$last->receiver:$last->sender;
            return ['student'=>$person,'last'=>$last,'messages'=>$thread];
        })->filter(fn($c)=>$c['student']->role==='student')->sortByDesc(fn($c)=>$c['last']->created_at);
        $coverageContacts=DriverUnavailabilityReport::with('subscription.student.user')->where('backup_driver_id',$driver->id)->where('status','backup_found')->get()->pluck('subscription.student.user');
        $chatContacts = $subscriptions->pluck('student.user')->merge($coverageContacts)->merge($messages->map(fn ($message) => $message->sender_id === $request->user()->id ? $message->receiver : $message->sender))
            ->filter(fn ($contact) => $contact?->role === 'student')->unique('id')->values();
        $conversations = $conversations->filter(fn ($conversation) => $chatContacts->contains('id',$conversation['student']->id));
        $selected = $request->has('conversation') ? $conversations->get($request->integer('conversation')) : null;
        if ($request->route('page')==='messages' && $request->has('conversation')) {
            $contact = $chatContacts->firstWhere('id', $request->integer('conversation'));
            if ($contact && ! $selected) $selected = ['student'=>$contact,'last'=>null,'messages'=>collect()];
            abort_unless($contact && $selected,404);
            Message::where('sender_id',$contact->id)->where('receiver_id',$request->user()->id)->whereNull('read_at')->update(['read_at'=>now()]);
        }
        }
        $activeOverview=null;
        if($page==='active'){
            $month=$request->validate(['month'=>['nullable','date_format:Y-m']])['month']??null;
            $activeOverview=app(\App\Services\ActiveSubscriptionOverview::class)->build($active,$month);
        }
        $emergencyReports=$page==='emergency'
            ? DriverUnavailabilityReport::with(['subscription.student.user','subscription.schedules','driver.user','backupDriver.user'])
                ->where(fn($q)=>$q->where('driver_id',$driver->id)->orWhere('backup_driver_id',$driver->id)
                    ->orWhereJsonContains('offer_history',['driver_id'=>$driver->id]))
                ->latest('unavailable_date')->get() : collect();
        $suitableDriverCounts=$page==='emergency' && $request->query('tab')==='current'
            ? app(\App\Services\EmergencyReplacement::class)->suitableDriverCounts($emergencyReports,$driver->id) : [];
        return compact('driver','subscriptions','pending','active','tripSubscribers','payments','reviews','notifications','conversations','selected','chatContacts','activeOverview','emergencyReports','suitableDriverCounts');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $driver=$request->user()->driver;
        $userData=$request->validate(['name'=>['required','string','max:255'],'email'=>['required','email',Rule::unique('users')->ignore($request->user()->id)],'phone'=>['required','string','max:25']]);
        $driverData=$request->validate(['service_area'=>['required','string',Rule::in(array_keys(app(\App\Services\SubscriptionPricing::class)->driverDistrictOptions()))],'availability'=>['required',Rule::in(['morning','afternoon','morning_afternoon'])],'service_description'=>['nullable','string','max:1000']]);
        $userData['location']=$driverData['service_area'];
        DB::transaction(function()use($request,$driver,$userData,$driverData){
            \App\Models\Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            if ($driver->service_area!==$driverData['service_area'] && DriverUnavailabilityReport::where('backup_driver_id',$driver->id)->whereDate('unavailable_date','>=',today())
                ->where(fn($q)=>$q->where('status','backup_found')->orWhere(fn($q)=>$q->where('status','offered')->where('offer_expires_at','>',now())))->exists()) {
                app(\App\Services\EmergencyReplacement::class)->fail('لا يمكن تغيير الحي أثناء تغطية طارئة سارية.', 'Service district cannot change during an active emergency offer or coverage commitment.');
            }
            $request->user()->update($userData);$driver->update($driverData);
        });
        return back()->with('success', ['ar' => 'تم حفظ الملف الشخصي.', 'en' => 'Profile saved successfully.']);
    }

    public function updateProfilePhoto(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);

        $driver = $request->user()->driver;
        $newPath = $request->file('photo')->store('driver-photos', 'local');
        $oldPath = $driver->driver_photo_path;
        $driver->update(['driver_photo_path' => $newPath]);
        if ($oldPath) Storage::disk('local')->delete($oldPath);

        return back()->with('success', ['ar' => 'تم تحديث صورة الملف الشخصي.', 'en' => 'Profile image updated successfully.']);
    }

    public function updateVehicle(Request $request): RedirectResponse
    {
        $driver = $request->user()->driver;
        $vehicle = $driver->vehicle;
        abort_unless($vehicle, 404);
        $data = $request->validate([
            'pricing_profile_id' => ['required', Rule::in(array_keys(app(\App\Services\SubscriptionPricing::class)->profiles()))],
            'vehicle_year' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'plate_number' => ['required', 'string', 'max:30', Rule::unique('vehicles')->ignore($vehicle->id)],
            'vehicle_color' => ['required', 'string', 'max:50'],
            'vehicle_seats' => ['required', 'integer', 'min:1', 'max:20'],
            'vehicle_photo' => ['nullable', 'image', 'max:2048'],
        ]);
        $vehicleData = [
            ...app(\App\Services\SubscriptionPricing::class)->vehicleData($data),
            'year' => $data['vehicle_year'],
            'plate_number' => $data['plate_number'],
            'color' => $data['vehicle_color'],
            'seats' => $data['vehicle_seats'],
        ];
        if ($request->hasFile('vehicle_photo')) {
            $newPhoto = $request->file('vehicle_photo')->store('vehicle-photos', 'local');
            $oldPhoto = $vehicle->photo_path;
            $vehicleData['photo_path'] = $newPhoto;
        }
        DB::transaction(function () use ($driver,$vehicle,$vehicleData) {
            \App\Models\Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $changed=$vehicle->pricing_profile_id!==$vehicleData['pricing_profile_id'] || (int)$vehicle->seats!==$vehicleData['seats'];
            if ($changed && DriverUnavailabilityReport::where('backup_driver_id',$driver->id)->whereDate('unavailable_date','>=',today())
                ->where(fn($q)=>$q->where('status','backup_found')->orWhere(fn($q)=>$q->where('status','offered')->where('offer_expires_at','>',now())))->exists()) {
                app(\App\Services\EmergencyReplacement::class)->fail('لا يمكن تغيير فئة المركبة أو سعتها أثناء وجود تغطية طارئة سارية.', 'Vehicle profile/capacity cannot change during an active emergency coverage offer or commitment.');
            }
            if ($changed && Subscription::where('driver_id',$driver->id)->whereIn('status',['accepted','active'])->where('end_date','>=',today())->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['vehicle_seats'=>\App\Services\SubscriptionPricing::message('لا يمكن تغيير فئة المركبة أو سعتها أثناء اشتراك سارٍ.','Vehicle profile/capacity cannot change during an active subscription.')]);
            }
            $vehicle->update($vehicleData);
        });
        if (isset($oldPhoto) && $oldPhoto) Storage::disk('local')->delete($oldPhoto);
        return back()->with('success', ['ar' => 'تم حفظ بيانات المركبة.', 'en' => 'Vehicle information saved successfully.']);
    }

    public function uploadVehicleDocument(Request $request, string $document): RedirectResponse
    {
        abort_unless(in_array($document, ['registration', 'license', 'id'], true), 404);
        $request->validate(['document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $driver = $request->user()->driver;
        $target = $document === 'registration' ? $driver->vehicle : $driver;
        abort_unless($target, 404);
        $field = match ($document) {
            'registration' => 'registration_path',
            'license' => 'driving_license_path',
            'id' => 'id_document_path',
        };
        $newPath = $request->file('document')->store('verification-documents', 'local');
        $oldPath = $target->{$field};
        try {
            DB::transaction(function () use ($target, $field, $newPath, $driver) {
                $target->update([$field => $newPath]);
                $driver->update(['verification_status' => 'pending', 'verification_note' => null, 'verified_at' => null]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        return back()->with('success', ['ar' => 'تم رفع المستند للمراجعة.', 'en' => 'Document uploaded for review.']);
    }

    public function vehicleFile(Request $request, string $file)
    {
        $driver = $request->user()->driver;
        $path = match ($file) {
            'photo' => $driver?->vehicle?->photo_path,
            'registration' => $driver?->vehicle?->registration_path,
            'license' => $driver?->driving_license_path,
            'id' => $driver?->id_document_path,
            default => abort(404),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path);
    }

    public function updateAvailability(Request $request): RedirectResponse|JsonResponse
    {
        $schedule=app(\App\Services\DriverSchedule::class);
        $data=$schedule->validate($request->all());
        DB::transaction(function() use($request,$data,$schedule){
            $driver=\App\Models\Driver::whereKey($request->user()->driver->id)->lockForUpdate()->firstOrFail();
            $schedule->protectAgreements($driver,$data);
            foreach(range(0,6) as $day){
                $row=$data['days'][$day]??null;
                DriverAvailability::updateOrCreate(['driver_id'=>$driver->id,'day_of_week'=>$day],[
                    'is_available'=>(bool)$row,'start_time'=>$row['start']??null,'end_time'=>$row['end']??null]);
            }
        });
        if ($request->expectsJson()) return response()->json(['saved'=>true]);
        return redirect()->route('driver.page','availability')->with('success', ['ar'=>'تم حفظ مواعيد الرحلة.','en'=>'Trip times saved.']);
    }

    public function decideSubscription(Request $request, Subscription $subscription): RedirectResponse
    {
        $data=$request->validate(['decision'=>['required',Rule::in(['accept','reject'])]]);
        DB::transaction(function () use ($request, $subscription, $data) {
            $driver=\App\Models\Driver::with(['vehicle','availabilities'])->whereKey($request->user()->driver->id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::lockForUpdate()->findOrFail($subscription->id);
            abort_unless($subscription->driver_id===$request->user()->driver->id && $subscription->status==='pending',403);
            if ($data['decision']==='accept' && $subscription->pricing_snapshot) {
                $request->validate(['accept_pricing_terms'=>['accepted']],['accept_pricing_terms.accepted'=>\App\Services\SubscriptionPricing::message('للقبول، أكد التزامك بالسعر وتشغيل الخدمة حتى دون اكتمال العدد الاقتصادي.','To accept, confirm the price and operating commitment even below economic enrollment.')]);
                $pricing=app(\App\Services\SubscriptionPricing::class);
                $snapshot=$subscription->pricing_snapshot;
                if ($snapshot['vehicle_fingerprint']!==$pricing->vehicleFingerprint($driver)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['pricing'=>\App\Services\SubscriptionPricing::message('تغيرت المركبة بعد حساب السعر؛ اطلب مراجعة السعر قبل القبول.','Vehicle changed after pricing; a new reviewed request is required.')]);
                }
                $pricing->availability($driver,$snapshot['input_snapshot']['days']);
                $locked=Subscription::where('driver_id',$driver->id)->where('pricing_service_key',$subscription->pricing_service_key)
                    ->whereIn('status',['accepted','active','completed'])->oldest('id')->first();
                if ($locked && $locked->monthly_price!==$subscription->monthly_price) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['pricing'=>\App\Services\SubscriptionPricing::message('هذا الطلب يحمل سعرًا سابقًا مختلفًا؛ يلزم طلب جديد بالسعر الموحد.','This request has an older different price; a new request at the locked service price is required.')]);
                }
            }
            if ($data['decision']==='accept' && $driver->vehicle) app(\App\Services\SubscriptionPricing::class)->assertCapacity($driver,$subscription);
            $subscription->update(['status'=>$data['decision']==='accept'?'active':'rejected','responded_at'=>now()]);
            if ($data['decision'] === 'accept' && ! $subscription->payment()->exists()) {
                Payment::create(['subscription_id'=>$subscription->id,'amount'=>$subscription->period_amount ?? $subscription->monthly_price,
                    'method'=>$subscription->payment_method,'status'=>'pending','reference'=>'PAY-'.strtoupper((string) \Illuminate\Support\Str::ulid())]);
            }
            Notification::create(['user_id'=>$subscription->student->user_id,'title'=>$data['decision']==='accept'?'Request accepted':'Request rejected','body'=>'Your monthly subscription request was updated.']);
        });
        return back()->with('success', ['ar' => 'تم تحديث الطلب.', 'en' => 'Request updated successfully.']);
    }

    public function decidePayment(Request $request, Payment $payment): RedirectResponse
    {
        $data=$request->validate(['decision'=>['required',Rule::in(['accept','reject'])], 'received_amount'=>['nullable','numeric','min:0.01','decimal:0,2']]);
        DB::transaction(function () use ($request,$payment,$data) {
            $payment=Payment::lockForUpdate()->findOrFail($payment->id);
            abort_unless($payment->subscription->driver_id===$request->user()->driver->id && $payment->review_status==='under_review' && $payment->status!=='paid',403);
            if($data['decision']==='accept'){
                $received=round((float)($data['received_amount']??$payment->remaining),2);
                if($received<=0 || $received>$payment->remaining) throw \Illuminate\Validation\ValidationException::withMessages(['received_amount'=>app()->getLocale()==='ar'?'المبلغ المستلم يجب ألا يتجاوز المبلغ المتبقي.':'Received amount must not exceed the remaining balance.']);
                $total=round($payment->received+$received,2);$full=$total>=(float)$payment->amount;
                $payment->update(['received_amount'=>$total,'review_status'=>$full?'accepted':null,'status'=>$full?'paid':'pending','paid_at'=>$full?now():null]);
            }else{
                $payment->update(['review_status'=>'rejected','status'=>'unpaid']);
            }
            Notification::create(['user_id'=>$payment->subscription->student->user_id,'title'=>$data['decision']==='accept'?'Payment accepted':'Payment rejected','body'=>$data['decision']==='accept'?'Your payment has been accepted.':'Your payment has been rejected.']);
        });
        return back()->with('success', ['ar' => 'تم تحديث حالة الدفع.', 'en' => 'Payment status updated successfully.']);
    }

    public function paymentReceipt(Request $request,Payment $payment)
    {
        abort_unless($payment->subscription->driver_id===$request->user()->driver->id,403);
        abort_unless($payment->receipt_path && Storage::disk('public')->exists($payment->receipt_path),404);
        return Storage::disk('public')->response($payment->receipt_path,null,['X-Content-Type-Options'=>'nosniff']);
    }

    public function sendMessage(Request $request): RedirectResponse|JsonResponse
    {
        $data=$request->validate(['receiver_id'=>['required','integer'],'body'=>['required','string','max:5000']]);
        $student=User::where('role','student')->findOrFail($data['receiver_id']);
        $hasSubscription=$student->student?->subscriptions()->where('driver_id',$request->user()->driver->id)->exists() ?? false;
        $hasConversation=Message::where(fn ($query) => $query->where('sender_id',$student->id)->where('receiver_id',$request->user()->id))
            ->orWhere(fn ($query) => $query->where('sender_id',$request->user()->id)->where('receiver_id',$student->id))->exists();
        $hasCoverage=DriverUnavailabilityReport::where('backup_driver_id',$request->user()->driver->id)->where('status','backup_found')->whereHas('subscription.student',fn($q)=>$q->where('user_id',$student->id))->exists();
        abort_unless($hasSubscription || $hasConversation || $hasCoverage,403);
        $message = Message::create(['sender_id'=>$request->user()->id,'receiver_id'=>$student->id,'body'=>$data['body']]);
        if ($request->expectsJson()) return response()->json(['id'=>$message->id],201);
        return redirect()->route('driver.page',['page'=>'messages','conversation'=>$student->id]);
    }

    public function emergency(Request $request): RedirectResponse
    {
        $request->merge(['scope'=>$request->input('subscription_id')==='all'?'all':($request->input('scope')??'one')]);
        if ($request->input('subscription_id')==='all') $request->merge(['subscription_id'=>null]);
        $data=$request->validate(['scope'=>['required','in:one,all'],'subscription_id'=>['required_if:scope,one','nullable','integer'],
            'unavailable_date'=>['required','date','after_or_equal:today'],'reason'=>['nullable','string','max:1000']]);
        app(\App\Services\EmergencyReplacement::class)->report($request->user()->driver,$data);
        return redirect()->route('driver.page',['page'=>'emergency','tab'=>'current'])->with('success', ['ar'=>'تم تسجيل بلاغ الرحلة والبحث عن سائق يغطي جميع المتأثرات. راجع الحالات الحالية؛ التغطية تتأكد بعد قبوله.',
            'en'=>'Trip report saved. A driver must cover all affected students. See Current cases; coverage requires acceptance.']);
    }
}
