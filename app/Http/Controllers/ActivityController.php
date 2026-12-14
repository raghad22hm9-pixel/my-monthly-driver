<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function badges(Request $request): JsonResponse
    {
        app(\App\Services\EmergencyHeartbeat::class)->tick();
        $user = $request->user();
        return response()->json([
            'messages' => in_array($user->role, ['student', 'driver'], true)
                ? Message::where('receiver_id', $user->id)->whereNull('read_at')->count()
                : 0,
            'notifications' => $user->notifications()->whereNull('read_at')->count(),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['student', 'driver'], true), 403);
        $allowed = $this->allowedContacts($user);
        $selectedId = $request->integer('conversation');
        abort_if($selectedId && ! $allowed->has($selectedId), 404);

        if ($selectedId) {
            Message::where('sender_id', $selectedId)->where('receiver_id', $user->id)
                ->whereNull('read_at')->update(['read_at' => now()]);
        }

        $messages = Message::where(function ($query) use ($user) {
            $query->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
        })->orderBy('id')->get();

        $conversations = $messages->groupBy(fn ($message) => $message->sender_id === $user->id ? $message->receiver_id : $message->sender_id)
            ->filter(fn ($thread, $id) => $allowed->has((int) $id))
            ->map(function ($thread, $id) use ($allowed, $user) {
                $person = $allowed->get((int) $id);
                return [
                    'id' => $person->id,
                    'name' => $person->name,
                    'photo' => $person->role==='driver' ? $person->driver?->profile_photo_url : null,
                    'last' => $thread->last()->body,
                    'unread' => $thread->where('receiver_id', $user->id)->whereNull('read_at')->count(),
                ];
            })->sortByDesc(fn ($conversation) => $messages->last(fn ($message) =>
                $message->sender_id === $conversation['id'] || $message->receiver_id === $conversation['id']
            )?->id)->values();

        $thread = $selectedId ? $messages->filter(fn ($message) =>
            ($message->sender_id === $user->id && $message->receiver_id === $selectedId) ||
            ($message->sender_id === $selectedId && $message->receiver_id === $user->id)
        )->map(fn ($message) => [
            'id' => $message->id,
            'body' => $message->body,
            'sent' => $message->sender_id === $user->id,
            'time' => $message->created_at->format('g:i A'),
        ])->values() : collect();

        return response()->json(['conversations' => $conversations, 'messages' => $thread]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $latest = $user->notifications()->latest()->take(2)->get()->map(fn ($notice) => [
            'id' => $notice->id,
            'title' => $notice->title,
            'body' => $notice->body,
            'translations' => $notice->translations,
            'time' => $notice->created_at->copy()->locale('en')->diffForHumans(),
            'time_translations' => ['ar'=>$notice->created_at->copy()->locale('ar')->diffForHumans(), 'en'=>$notice->created_at->copy()->locale('en')->diffForHumans()],
            'unread' => $notice->read_at === null,
        ]);
        return response()->json([
            'unread' => $user->notifications()->whereNull('read_at')->count(),
            'latest' => $latest,
        ]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['nullable', 'integer']]);
        $query = $request->user()->notifications()->whereNull('read_at');
        if (! empty($data['id'])) $query->whereKey($data['id']);
        $query->update(['read_at' => now()]);
        return response()->json(['unread' => $request->user()->notifications()->whereNull('read_at')->count()]);
    }

    private function allowedContacts(User $user)
    {
        if ($user->role === 'student') {
            return User::with('driver')->where('status','active')->whereHas('driver', fn ($query) => $query->where('verification_status', 'approved'))->get()->keyBy('id');
        }
        $ids = $user->driver?->subscriptions()->pluck('student_id') ?? collect();
        $ids=$ids->merge(\App\Models\DriverUnavailabilityReport::with('subscription')->where('backup_driver_id',$user->driver?->id)->where('status','backup_found')->get()->pluck('subscription.student_id'));
        $messaged = Message::where('receiver_id', $user->id)->pluck('sender_id')
            ->merge(Message::where('sender_id', $user->id)->pluck('receiver_id'));
        return User::where('role', 'student')->where(fn ($query) => $query
            ->whereHas('student', fn ($students) => $students->whereIn('id', $ids))
            ->orWhereIn('id', $messaged))->get()->keyBy('id');
    }
}
