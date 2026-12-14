<?php
namespace App\Http\Middleware;

use App\Support\PageSession;
use Closure;
use Illuminate\Http\Request;

class EnsurePageSession
{
    public function handle(Request $request, Closure $next)
    {
        // Public media deliberately has no session and retains its existing cache policy.
        if (!$request->hasSession()) return $next($request);
        $context=PageSession::context($request);
        $provided=$request->header('X-Page-Context')??$request->input('_page_context');
        if (!$request->routeIs('session.status','session.changed') && is_string($provided) && !hash_equals($context,$provided)) {
            if ($request->expectsJson() || $request->header('X-Dashboard-Navigation'))
                return response()->json(['session_changed'=>true,'redirect'=>route('session.changed')],409)->header('Cache-Control','private, no-store');
            return redirect()->route('session.changed',[],303);
        }
        $response=$next($request);
        $response->headers->set('X-Session-Context',PageSession::context($request));
        if ($request->routeIs('student.*','driver.*','admin.*','session.*') && str_contains($response->headers->get('Content-Type',''),'text/html'))
            $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
