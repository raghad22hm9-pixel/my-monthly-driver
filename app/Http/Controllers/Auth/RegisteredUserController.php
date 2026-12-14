<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function choose(Request $request): View
    {
        if (in_array($request->query('type'), ['student', 'driver'], true)) {
            return $this->create($request->query('type'));
        }

        return view('auth.register');
    }

    public function create(string $role): View
    {
        abort_unless(in_array($role, ['student', 'driver'], true), 404);

        return view('auth.register-form', compact('role'));
    }

    public function store(Request $request, string $role): RedirectResponse|JsonResponse
    {
        abort_unless(in_array($role, ['student', 'driver'], true), 404);

        $pricing=app(\App\Services\SubscriptionPricing::class);
        if($role==='driver' && !$request->filled('vehicle_seats')){
            $profileId=$request->input('pricing_profile_id','');
            $profile=is_string($profileId)?($pricing->profiles()[$profileId]??null):null;
            if($profile)$request->merge(['vehicle_seats'=>$profile['passenger_seats']]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/', 'unique:users,phone'],
            'location' => [Rule::excludeIf($role==='driver'), 'required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', 'min:8'],
            'service_area' => [Rule::requiredIf($role === 'driver'), 'nullable', 'string', Rule::in(array_keys($pricing->driverDistrictOptions()))],
            'availability' => [Rule::requiredIf($role === 'driver'), 'nullable', Rule::in(['morning_afternoon', 'morning', 'afternoon'])],
            'service_description' => [Rule::requiredIf($role === 'driver'), 'nullable', 'string', 'max:1000'],
            'pricing_profile_id' => [Rule::requiredIf($role === 'driver'), 'nullable', Rule::in(array_keys(app(\App\Services\SubscriptionPricing::class)->profiles()))],
            'vehicle_seats' => [Rule::requiredIf($role === 'driver'), 'nullable','integer','min:1','max:19'],
            'vehicle_year' => [Rule::requiredIf($role === 'driver'), 'nullable', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'plate_number' => [Rule::requiredIf($role === 'driver'), 'nullable', 'string', 'max:30', 'unique:vehicles,plate_number'],
            'vehicle_color' => [Rule::requiredIf($role === 'driver'), 'nullable', 'string', 'max:50'],
            'driver_photo' => [Rule::requiredIf($role === 'driver'), 'nullable', 'image', 'max:2048'],
            'vehicle_photo' => [Rule::requiredIf($role === 'driver'), 'nullable', 'image', 'max:2048'],
            'id_document' => [Rule::requiredIf($role === 'driver'), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'vehicle_registration' => [Rule::requiredIf($role === 'driver'), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'driving_license' => [Rule::requiredIf($role === 'driver'), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $driverData = [];
        $vehicleData = [];

        if ($role === 'driver') {
            $validated['location']=$validated['service_area'];
            $driverData = collect($validated)->only([
                'service_area', 'availability', 'service_description',
            ])->all();

            $vehicleData = [
                ...app(\App\Services\SubscriptionPricing::class)->vehicleData($validated),
                'year' => $validated['vehicle_year'],
                'plate_number' => $validated['plate_number'],
                'color' => $validated['vehicle_color'],
                'photo_path' => $request->file('vehicle_photo')->store('vehicle-photos', 'local'),
                'registration_path' => $request->file('vehicle_registration')->store('verification-documents', 'local'),
            ];

            $driverData['verification_status'] = 'pending';
            $driverData['driver_photo_path'] = $request->file('driver_photo')->store('driver-photos', 'local');
            $driverData['id_document_path'] = $request->file('id_document')->store('verification-documents', 'local');
            $driverData['driving_license_path'] = $request->file('driving_license')->store('verification-documents', 'local');
        }

        $user = DB::transaction(function () use ($validated, $role, $driverData, $vehicleData) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'location' => $validated['location'],
                'role' => $role,
                'status' => 'active',
                'password' => $validated['password'],
            ]);

            if ($role === 'student') {
                $user->student()->create();
            } else {
                $driver = $user->driver()->create($driverData);
                $driver->vehicle()->create($vehicleData);
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);

        if ($request->expectsJson()) {
            $request->session()->flash('success', 'Welcome! Your account is ready.');
            return response()->json(['redirect' => route($user->dashboardRoute())], 201);
        }

        return redirect()->route($user->dashboardRoute())->with('success', 'Welcome! Your account is ready.');
    }
}
