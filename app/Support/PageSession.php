<?php
namespace App\Support;
use Illuminate\Http\Request;

class PageSession
{
    public static function context(Request $request): string
    {
        if (!$request->hasSession() || !$request->user()) return 'guest';
        return hash_hmac('sha256',$request->user()->id.'|'.$request->session()->getId(),config('app.key'));
    }
}
