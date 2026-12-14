<?php
namespace App\Http\Controllers;
use App\Models\Driver;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
class PublicController extends Controller {
    public function searchService(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        // A failed new search must not redisplay the previous district's results.
        $request->session()->forget(['pricing.search','pricing.quotes']);
        $input=app(\App\Services\SubscriptionPricing::class)->inputs($request->all());
        app(\App\Services\SubscriptionPricing::class)->validateSearchReference($input);
        $request->session()->put('pricing.search',$input);
        $request->session()->forget('pricing.quotes');
        return redirect()->route($request->user()?->role==='student'?'student.drivers.index':'drivers.index');
    }
    public function photo(\Illuminate\Http\Request $request,Driver $driver)
    {
        abort_unless($driver->driver_photo_path && Storage::disk('local')->exists($driver->driver_photo_path), 404);
        $path=Storage::disk('local')->path($driver->driver_photo_path);
        $version=substr(hash('sha256',$driver->driver_photo_path),0,12);
        $versioned=hash_equals($version,(string)$request->query('v',''));
        $response=response()->file($path)->setPublic()->setMaxAge($versioned?86400:0);
        $response->setEtag(hash('sha256',$driver->driver_photo_path.'|'.filemtime($path).'|'.filesize($path)));
        $response->setLastModified(new \DateTimeImmutable('@'.filemtime($path)));
        $response->headers->addCacheControlDirective($versioned?'immutable':'must-revalidate');
        $response->isNotModified($request);
        return $response;
    }
    private function driverQuery(?int $limit=null) { return Driver::with(['user', 'vehicle','availabilities'])->withCount('reviews')->withAvg('reviews', 'rating')->where('verification_status','approved')->whereHas('user', fn ($query) => $query->where('status', 'active'))->orderBy('id')->when($limit,fn($query)=>$query->limit($limit))->get(); }
    public function home(): View { return view('home', ['drivers'=>$this->driverQuery(3)]); }
    public function show(int $driver): View
    {
        $driver = Driver::with(['user', 'vehicle', 'reviews.student.user'])->withCount('reviews')->withAvg('reviews', 'rating')
            ->where('verification_status', 'approved')
            ->whereHas('user', fn ($query) => $query->where('status', 'active'))
            ->findOrFail($driver);

        return view('driver-profile', compact('driver'));
    }
    public function drivers(): View
    {
        $pricing=app(\App\Services\SubscriptionPricing::class);
        $service=session('pricing.search'); $quotes=[];
        if ($service) {
            try { $service=$pricing->inputs($service); }
            catch (\Illuminate\Validation\ValidationException) { session()->forget('pricing.search'); $service=null; }
        }
        $candidates=$service ? $this->driverQuery() : collect();
        if ($service) foreach ($candidates as $model) {
            if (!$pricing->servesDistrict($model,$service['district_id'])) continue;
            try {
                $seats=$pricing->assertServiceMatch($model,$service);
                $quote=$pricing->estimateForSearch($model,$service);
            } catch (\Illuminate\Validation\ValidationException) { continue; }
            $quotes[$model->id]=['quote'=>$quote,'error'=>null,'suitable'=>true,'reason'=>null,'available_seats'=>$seats];
        }
        session()->put('pricing.quotes',$quotes);
        $relationships = auth()->user()?->role === 'student'
            ? auth()->user()->student?->subscriptions()->whereIn('status', ['pending', 'accepted', 'active'])->get()->groupBy('driver_id')
            : collect();
        $drivers = $candidates->filter(fn($driver)=>isset($quotes[$driver->id]))->sort(function($a,$b)use($quotes){
            return ($quotes[$b->id]['suitable']<=>$quotes[$a->id]['suitable']) ?: ($b->rating<=>$a->rating) ?: ($a->id<=>$b->id);
        })->map(fn (Driver $driver) => [
            'id'=>$driver->id, 'name'=>$driver->user->name,
            'photo'=>$driver->profile_photo_url, 'rating'=>(float)$driver->rating, 'reviews'=>$driver->reviews_count,
            'area'=>$driver->service_area, 'capacity'=>(int)$driver->vehicle_seats, 'available_seats'=>$quotes[$driver->id]['available_seats'],
            'vehicle'=>$driver->vehicle_model.' · '.$driver->vehicle_year,
            'availability'=>match($driver->availability){'morning'=>'Morning','afternoon'=>'Afternoon',default=>'Morning & Afternoon'},
            'availability_ar'=>match($driver->availability){'morning'=>'صباحًا','afternoon'=>'مساءً',default=>'صباحًا ومساءً'},
            'price'=>$quotes[$driver->id]['quote']['monthly_price_sar']??null,
            'quote'=>$quotes[$driver->id]['quote']??null, 'pricing_error'=>$quotes[$driver->id]['error']??null,
            'suitable'=>$quotes[$driver->id]['suitable'],'reason'=>$quotes[$driver->id]['reason'],
            'schedule'=>$driver->availabilities->filter(fn($slot)=>isset($service['days'][$slot->day_of_week]) && $slot->is_available && $slot->start_time && $slot->end_time),
            'available'=>$driver->is_available,
            'subscription_status'=>$relationships->get($driver->id)?->first(fn ($subscription) => in_array($subscription->status, ['accepted', 'active'], true))?->status
                ?? $relationships->get($driver->id)?->first()?->status,
        ]);
        return view('find-drivers', ['drivers'=>$drivers,'showResults'=>(bool)$service,'service'=>$service]);
    }
}
