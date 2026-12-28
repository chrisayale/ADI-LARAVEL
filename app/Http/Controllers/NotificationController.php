<?php
// app/Http/Controllers/NotificationController.php

namespace App\Http\Controllers;

use App\Models\MemberNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    private const TYPES = ['admin_message', 'loan_update', 'savings_update', 'meeting', 'system'];
    private const ROLES = ['member', 'collector', 'treasurer'];

    /** The notifications of the person who is signed in. */
    public function index(Request $request)
    {
        $type = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : '';
        $filter = in_array($request->query('filter'), ['unread', 'read'], true) ? $request->query('filter') : 'all';
        $own = fn (string $filter) => MemberNotification::where('user_id', auth()->id())->when($type, fn ($query) => $query->where('type', $type))
            ->when($filter === 'unread', fn ($query) => $query->unread())->when($filter === 'read', fn ($query) => $query->read());

        return view('notifications.index', [
            'notifications' => $own($filter)->with('sender')->latest()->latest('id')->paginate(20)->withQueryString(),
            'counts' => ['all' => $own('all')->count(), 'unread' => $own('unread')->count(), 'read' => $own('read')->count()],
            'types' => self::TYPES, 'type' => $type, 'filter' => $filter,
        ]);
    }

    /**
     * Show form to create a new notification (admin only)
     */
    public function create()
    {
        // Only admin can access this
        if (!auth()->user()->hasRole('admin')) {
            abort(403, __('msg_unauthorized_access'));
        }

        $active = fn () => User::inCurrentSacco()->where('status', 'active');

        return view('notifications.create', [
            'members' => $active()->role('member')->orderBy('name')->get(['id', 'name', 'membership_number']),
            'everyone' => $active()->count(),
            'roles' => collect(self::ROLES)->mapWithKeys(fn ($role) => [$role => $active()->role($role)->count()]),
            'types' => self::TYPES,
            // One line for each message, whatever the number of people who received it
            'sent' => MemberNotification::where('sender_id', auth()->id())->selectRaw('title, message, type, MAX(created_at) as sent_at, COUNT(*) as people, COUNT(read_at) as opened')
                ->groupByRaw('title, message, type, DATE(created_at)')->orderByDesc('sent_at')->limit(6)->get(),
        ]);
    }

    /**
     * Send notification to users (admin only)
     */
    public function send(Request $request)
    {
        // Only admin can send notifications
        if (!auth()->user()->hasRole('admin')) {
            return response()->json(['error' => __('msg_unauthorized')], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
            'type' => ['required', Rule::in(self::TYPES)],
            'recipient_type' => 'required|in:all,role,specific',
            'role' => ['required_if:recipient_type,role', 'nullable', Rule::in(self::ROLES)],
            'recipients' => 'required_if:recipient_type,specific|nullable|array',
            'recipients.*' => [User::inCurrentSaccoRule()],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $senderId = auth()->id();
            $type = $request->type;
            $title = $request->title;
            $message = $request->message;

            $recipientIds = [];

            // Determine recipients based on selection
            if ($request->recipient_type === 'all') {
                // Send to all users (or just members? Let's send to all)
                $recipientIds = User::inCurrentSacco()->where('status', 'active')->pluck('id')->toArray();
            } elseif ($request->recipient_type === 'role') {
                // Send to specific role
                $recipientIds = User::inCurrentSacco()->role($request->role)
                    ->where('status', 'active')
                    ->pluck('id')
                    ->toArray();
            } else {
                // Send to specific users
                $recipientIds = array_unique($request->recipients);
            }

            // Create notifications for each recipient
            foreach ($recipientIds as $userId) {
                MemberNotification::create([
                    'user_id' => $userId,
                    'sender_id' => $senderId,
                    'sacco_id' => auth()->user()->sacco_id,
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'read_at' => null
                ]);
            }

            DB::commit();

            $count = count($recipientIds);
            return redirect()->route('notifications.create')
                ->with('success', __('msg_notification_sent_recipients_count', ['count' => $count]));

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', __('msg_failed_to_send_notification_error', ['error' => $e->getMessage()]))
                ->withInput();
        }
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead($id)
    {
        $notification = MemberNotification::where('user_id', auth()->id())
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', __('msg_notification_marked_as_read'));
    }

    /**
     * Mark all notifications as read for the authenticated user
     */
    public function markAllRead()
    {
        MemberNotification::where('user_id', auth()->id())
            ->unread()
            ->update(['read_at' => now()]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => __('msg_all_notifications_marked_as_read')]);
        }

        return redirect()->back()->with('success', __('msg_all_notifications_marked_as_read_2'));
    }

    /**
     * Get unread count for AJAX
     */
    public function getUnreadCount()
    {
        try {
            $count = MemberNotification::where('user_id', auth()->id())
                ->unread()
                ->count();

            return response()->json(['count' => $count]);
        } catch (\Throwable $e) {
            // Log the error for debugging
            \Log::error('Error in NotificationController@getUnreadCount: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id' => auth()->id() ?? null
            ]);

            // Return a safe fallback response
            return response()->json(['count' => 0], 500);
        }
    }

    /**
     * Get recent notifications for header dropdown (AJAX)
     */
    public function getRecent()
    {
        try {
            $notifications = MemberNotification::with('sender')
                ->where('user_id', auth()->id())
                ->latest()
                ->limit(5)
                ->get()
                ->map(function($notification) {
                    return [
                        'id' => $notification->id,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'type' => $notification->type,
                        'icon' => $notification->icon,
                        'color' => $notification->color,
                        'is_read' => $notification->isRead(),
                        'created_at' => $notification->created_at ? $notification->created_at->diffForHumans() : 'Unknown',
                        'url' => route('notifications.show', $notification->id)
                    ];
                });

            $unreadCount = MemberNotification::where('user_id', auth()->id())
                ->unread()
                ->count();

            return response()->json([
                'notifications' => $notifications,
                'unread_count' => $unreadCount
            ]);
        } catch (\Throwable $e) {
            // Log the error for debugging
            \Log::error('Error in NotificationController@getRecent: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id' => auth()->id() ?? null
            ]);

            // Return a safe fallback response
            return response()->json([
                'notifications' => [],
                'unread_count' => 0
            ], 500);
        }
    }

    /**
     * Show single notification
     */
    public function show($id)
    {
        $notification = MemberNotification::with('sender')
            ->where('user_id', auth()->id())
            ->where('id', $id)
            ->firstOrFail();

        // Mark as read when viewed
        $notification->markAsRead();

        return view('notifications.show', compact('notification'));
    }

    /**
     * Delete a notification
     */
    public function destroy($id)
    {
        $notification = MemberNotification::where('user_id', auth()->id())
            ->where('id', $id)
            ->firstOrFail();

        $notification->delete();

        return redirect()->route('notifications.index')
            ->with('success', __('msg_notification_deleted_successfully'));
    }

    /**
     * Delete all read notifications
     */
    public function deleteAllRead()
    {
        MemberNotification::where('user_id', auth()->id())
            ->read()
            ->delete();

        return redirect()->route('notifications.index')
            ->with('success', __('msg_all_read_notifications_deleted'));
    }

    /**
     * API endpoint to get notifications for a specific user (for admin)
     */
    public function getUserNotifications(Request $request, $userId)
    {
        try {
            if (!auth()->user()->hasRole('admin')) {
                return response()->json(['error' => __('msg_unauthorized')], 403);
            }

            $user = User::inCurrentSacco()->findOrFail($userId);

            $notifications = MemberNotification::with('sender')
                ->where('user_id', $userId)
                ->latest()
                ->paginate(20);

            return response()->json([
                'user' => $user->name,
                'notifications' => $notifications
            ]);
        } catch (\Throwable $e) {
            // Log the error for debugging
            \Log::error('Error in NotificationController@getUserNotifications: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id' => auth()->id() ?? null,
                'target_user_id' => $userId
            ]);

            // Return a safe fallback response
            return response()->json([
                'error' => __('msg_internal_server_error')
            ], 500);
        }
    }
}
