<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionSchedule;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function page(string $page): View
    {
        if ($page==='emergency') app(\App\Services\EmergencyHeartbeat::class)->tick();
        abort_unless(in_array($page, ['subscription', 'schedule', 'payments', 'messages', 'notifications', 'history', 'reviews', 'profile', 'emergency'], true), 404);

        $student = request()->user()->student;
        $subscriptions = $student && in_array($page,['subscription','schedule','payments','history','reviews'],true) ? Subscription::with(['driver.user','driver.vehicle','payment','review','schedules'])->where('student_id',$student->id)->latest('start_date')->get() : collect();
        $activeSubscriptions = $subscriptions->whereIn('status',['accepted','active']);
        if (request()->filled('subscription_id') && in_array($page,['subscription','schedule','payments'],true)) {
            $activeSubscription = $activeSubscriptions->firstWhere('id',request()->integer('subscription_id'));
            abort_unless($activeSubscription,404);
            $nextTrip = \App\Support\NextTrip::forSubscription($activeSubscription);
        } else {
            $selectedActive = \App\Support\NextTrip::select($activeSubscriptions);
            $activeSubscription = $selectedActive['subscription'];
            $nextTrip = $selectedActive['trip'];
        }
        $payments = $subscriptions->pluck('payment')->filter();
        $notifications = $page === 'notifications' ? request()->user()->notifications()->latest()->get() : collect();
        $messages=collect();$conversations=collect();$chatContacts=collect();$selectedConversation=null;
        if ($page === 'messages') {
        $messages = Message::with(['sender.driver','receiver.driver'])->where(fn($query)=>$query->where('sender_id',request()->user()->id)->orWhere('receiver_id',request()->user()->id))->oldest()->orderBy('id')->get();
        $conversations = $messages->groupBy(fn($message) => $message->sender_id === auth()->id() ? $message->receiver_id : $message->sender_id)
            ->map(function ($thread) {
                $last = $thread->last();
                $person = $last->sender_id === auth()->id() ? $last->receiver : $last->sender;
                return ['driver' => $person, 'last' => $last, 'messages' => $thread];
            })->filter(fn($conversation) => $conversation['driver']->role === 'driver' && $conversation['driver']->driver)
            ->sortByDesc(fn($conversation) => $conversation['last']->created_at);
        $chatContacts = Driver::with('user')->where('verification_status', 'approved')
            ->whereHas('user', fn ($query) => $query->where('status','active'))->get()->map(function($driver){
                $driver->user->setRelation('driver',$driver);return $driver->user;
            })->filter()->values();
        $conversations = $conversations->filter(fn ($conversation) => $chatContacts->contains('id', $conversation['driver']->id));
        $selectedConversation = request()->has('conversation')
            ? $conversations->get(request()->integer('conversation'))
            : null;
        if ($page === 'messages' && request()->has('conversation')) {
            $contact = $chatContacts->firstWhere('id', request()->integer('conversation'));
            if ($contact && ! $selectedConversation) {
                $selectedConversation = ['driver' => $contact, 'last' => null, 'messages' => collect()];
            }
            abort_unless($contact && $selectedConversation, 404);
            Message::where('sender_id', $contact->id)->where('receiver_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        }
        }
        $reviewSubscription = $subscriptions->first(fn($subscription)=>$subscription->status === 'completed' && !$subscription->review);

        $emergencyReports=$page==='emergency' && $student
            ? \App\Models\DriverUnavailabilityReport::with(['subscription','driver.user','backupDriver.user'])
                ->whereHas('subscription',fn($q)=>$q->where('student_id',$student->id))->latest('unavailable_date')->get() : collect();
        return view('student.page', compact('page','activeSubscription','nextTrip','subscriptions','payments','notifications','messages','reviewSubscription','conversations','selectedConversation','chatContacts','emergencyReports'));
    }

    public function sendMessage(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'receiver_id' => ['required', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $receiver = \App\Models\User::where('role', 'driver')->whereHas('driver')->findOrFail($data['receiver_id']);
        abort_unless($receiver->driver->verification_status === 'approved' && $receiver->status === 'active', 403);
        $message = Message::create(['sender_id' => $request->user()->id, 'receiver_id' => $receiver->id, 'body' => $data['body']]);

        if ($request->expectsJson()) return response()->json(['id' => $message->id], 201);

        return redirect()->route('student.page', ['page' => 'messages', 'conversation' => $receiver->id]);
    }

    public function driver(int $driver): View
    {
        $model = Driver::with(['user','vehicle','reviews.student.user','availabilities'])->withCount('reviews')->withAvg('reviews', 'rating')->where('verification_status','approved')->whereHas('user', fn ($query) => $query->where('status','active'))->findOrFail($driver);
        return view('student.driver-profile', ['driver' => $this->presentDriver($model), 'driverReviews'=>$model->reviews,
            'subscriptionStatus'=>$this->subscriptionStatus($model->id), 'availabilities'=>$model->availabilities]);
    }

    public function subscribe(int $driver): View
    {
        $model = Driver::with(['user','vehicle','availabilities'])->where('verification_status','approved')->whereHas('user', fn ($query) => $query->where('status','active'))->findOrFail($driver);
        return view('student.subscribe', ['driver' => $this->presentDriver($model), 'subscriptionStatus'=>$this->subscriptionStatus($model->id),'form'=>session('pricing.search',[]),'quote'=>null,'quoteToken'=>null,'availabilities'=>$model->availabilities]);
    }

    public function sendRequest(Request $request, int $driver): RedirectResponse|View
    {
        $pricing=app(\App\Services\SubscriptionPricing::class);
        $model=Driver::with(['user','vehicle','availabilities'])->where('verification_status','approved')->where('is_available',true)
            ->whereHas('user',fn($q)=>$q->where('status','active'))->findOrFail($driver);
        if ($request->user()->student?->subscriptions()->where('driver_id',$driver)->whereIn('status',['pending','accepted','active'])->exists()) {
            throw ValidationException::withMessages(['driver'=>\App\Services\SubscriptionPricing::message('لديك طلب أو اشتراك قائم مع هذا السائق.','You already have a request or subscription with this driver.')]);
        }
        $input=$pricing->inputs($request->all());
        $data=$request->validate(['pickup_location'=>['required','string','max:255'],'payment_method'=>['required','in:cash,bank_transfer']]);
        $data=array_merge($input,$data);
        $data['dropoff_location']=$pricing->destinations()[$input['destination_id']][0];
        $days=collect($input['days']);
        if ($request->input('intent')==='preview') {
            $quote=$pricing->quote($model,$input);
            $pricing->assertServiceMatch($model,$input);
            $request->session()->put('pricing.search',$input);
            return view('student.subscribe',['driver'=>$this->presentDriver($model),'subscriptionStatus'=>null,
                'form'=>$data,'quote'=>$quote,'quoteToken'=>$pricing->token($model,$input,$quote),'availabilities'=>$model->availabilities]);
        }
        $request->validate(['quote_token'=>['required','string'],'accept_price'=>['accepted']],['quote_token.required'=>\App\Services\SubscriptionPricing::message('راجع السعر أولًا.','Review the price first.'),'accept_price.accepted'=>\App\Services\SubscriptionPricing::message('أكد مراجعتك للخدمة والسعر قبل إرسال الطلب.','Confirm that you reviewed the service and price before sending.')]);
        DB::transaction(function () use ($request,$driver,$data,$days,$input,$pricing) {
            $driverModel=Driver::with(['vehicle','availabilities'])->where('verification_status','approved')->where('is_available',true)
                ->whereHas('user',fn($q)=>$q->where('status','active'))->lockForUpdate()->findOrFail($driver);
            $student=$request->user()->student()->firstOrCreate([]);
            $student=$student->newQuery()->lockForUpdate()->findOrFail($student->id);
            if ($student->subscriptions()->where('driver_id',$driver)->whereIn('status',['pending','accepted','active'])->exists()) {
                throw ValidationException::withMessages(['driver'=>\App\Services\SubscriptionPricing::message('لديك طلب قائم مع هذا السائق.','You already have a request with this driver.')]);
            }
            $quote=$pricing->approvedQuote($driverModel,$input,$request->input('quote_token'));
            $pricing->assertServiceMatch($driverModel,$input);
            $subscription = Subscription::create([
                'reference' => 'SUB-'.strtoupper((string) \Illuminate\Support\Str::ulid()), 'student_id'=>$student->id, 'driver_id'=>$driverModel->id,
                'start_date'=>$data['start_date'], 'end_date'=>$data['end_date'],
                'pickup_location'=>$data['pickup_location'], 'dropoff_location'=>$data['dropoff_location'],
                'distance_km'=>$quote['months'][0]['calculation_context']['reference']['outbound_km'], 'monthly_price'=>$quote['monthly_price_sar'],
                'period_amount'=>$quote['period_amount_sar'],'pricing_snapshot'=>$quote,'pricing_service_key'=>$quote['service_key'],'priced_at'=>now(),
                'status'=>'pending', 'payment_method'=>$data['payment_method'],
            ]);
            foreach ($days as $index => $day) {
                SubscriptionSchedule::create(['subscription_id'=>$subscription->id, 'day_of_week'=>(int) $index,
                    'pickup_time'=>$day['pickup'], 'return_time'=>$day['return'], 'is_enabled'=>true]);
            }
            Notification::create(['user_id'=>$driverModel->user_id,'title'=>'New subscription request',
                'body'=>$request->user()->name.' sent a subscription request.']);
        });
        return redirect()->route('student.page', ['page' => 'subscription'])->with('success', ['ar'=>'تم إرسال طلب الاشتراك بنجاح.','en'=>'Subscription request sent successfully.']);
    }

    public function uploadReceipt(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->subscription->student->user_id === $request->user()->id
            && in_array($payment->subscription->status, ['accepted','active'], true)
            && $payment->method === 'bank_transfer' && $payment->status !== 'paid'
            && $payment->review_status !== 'under_review', 403);
        $data = $request->validate(['receipt' => ['required','file','mimes:jpg,jpeg,png,webp,pdf','max:5120']]);
        $path = $data['receipt']->store('receipts/'.$payment->subscription_id, 'public');
        $payment->update(['receipt_path'=>$path,'review_status'=>'under_review','status'=>'pending','rejection_reason'=>null]);
        Notification::create(['user_id'=>$payment->subscription->driver->user_id,'title'=>'Payment receipt uploaded',
            'body'=>'A student uploaded a payment receipt for review.']);
        return back()->with('success','تم إرسال الإيصال للسائق للمراجعة.');
    }

    public function claimCashPayment(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->subscription->student->user_id === $request->user()->id
            && in_array($payment->subscription->status, ['accepted','active'], true)
            && $payment->method === 'cash' && $payment->status !== 'paid'
            && $payment->review_status !== 'under_review', 403);
        $payment->update(['review_status'=>'under_review','status'=>'pending','rejection_reason'=>null]);
        Notification::create(['user_id'=>$payment->subscription->driver->user_id,'title'=>'Cash payment reported',
            'body'=>'A student reported a cash payment for your review.']);
        return back()->with('success','تم إرسال طلب تأكيد الدفع النقدي للسائق.');
    }

    public function storeReview(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->student->user_id === $request->user()->id && $subscription->status === 'completed', 403);
        $data = $request->validate(['rating'=>['required','integer','between:1,5'], 'comment'=>['nullable','string','max:2000']]);
        DB::transaction(function () use ($subscription, $data) {
            $subscription = Subscription::lockForUpdate()->findOrFail($subscription->id);
            abort_unless($subscription->status === 'completed',403);
            if ($subscription->review()->exists()) throw ValidationException::withMessages(['rating'=>'تم تقييم هذا الاشتراك من قبل.']);
            Review::create(['subscription_id'=>$subscription->id,'student_id'=>$subscription->student_id,'driver_id'=>$subscription->driver_id,
                'rating'=>$data['rating'],'comment'=>$data['comment'] ?? null]);
            $driver = Driver::findOrFail($subscription->driver_id);
            Notification::create(['user_id'=>$driver->user_id,'title'=>'New review received',
                'body'=>'A student reviewed your service.']);
        });
        return redirect()->route('student.page',['page'=>'reviews'])->with('success','تم حفظ تقييمك بنجاح.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
            'phone' => ['required', 'string', 'max:30'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'تم حفظ التغييرات.');
    }

    private function presentDriver(Driver $driver): array
    {
        return ['id'=>$driver->id,'user_id'=>$driver->user_id,'name'=>$driver->user->name,'photo'=>$driver->profile_photo_url,
            'rating'=>$driver->rating,'reviews'=>$driver->reviews_count,'area'=>$driver->service_area,
            'vehicle'=>$driver->vehicle_model.' · '.$driver->vehicle_year,
            'quote'=>session('pricing.quotes.'.$driver->id.'.quote'),'plate'=>$driver->plate_number,
            'color'=>$driver->vehicle_color,
            'available'=>$driver->is_available, 'description'=>$driver->service_description];
    }

    private function subscriptionStatus(int $driverId): ?string
    {
        $student = auth()->user()->student;
        if (!$student) return null;
        $statuses = $student->subscriptions()->where('driver_id',$driverId)->whereIn('status',['pending','accepted','active'])->pluck('status');
        return $statuses->first(fn ($status) => in_array($status,['accepted','active'],true)) ?? $statuses->first();
    }

}
