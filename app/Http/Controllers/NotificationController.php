<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(30),
        ]);
    }

    /**
     * Unread count for the badge, polled every 20 seconds by the bell
     * (resources/js/notify-bell.js). "latest" is the newest unread one; the
     * bell pops it up when its time "at" is newer than the last one it showed.
     */
    public function count(Request $request)
    {
        $latest = $request->user()->unreadNotifications()->first();

        return [
            'unread' => $request->user()->unreadNotifications()->count(),
            'latest' => $latest ? self::toast($latest) : null,
        ];
    }

    /** Mark as read and go where it points. */
    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return redirect($n->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    /** What the pop-up shows for one notification. */
    public static function toast(DatabaseNotification $n): array
    {
        return [
            'id'    => $n->id,
            'title' => self::title($n->data),
            'text'  => self::text($n->data),
            'url'   => route('notifications.open', $n->id),
            'at'    => $n->created_at->getTimestampMs(),
        ];
    }

    public static function title(array $d): string
    {
        return match ($d['kind'] ?? null) {
            'patient_ready'      => __('Patient ready'),
            'prescription_ready' => __('Prescription ready'),
            default              => __('Notification'),
        };
    }

    public static function text(array $d): string
    {
        return match ($d['kind'] ?? null) {
            'patient_ready'      => __('Serial :n, :name, is ready to see you.', ['n' => $d['serial_no'] ?? '', 'name' => $d['patient'] ?? '']),
            'prescription_ready' => __('Prescription :rx for serial :n, :name, is finalised. Print it and close the visit.', ['rx' => $d['rx_number'] ?? '', 'n' => $d['serial_no'] ?? '', 'name' => $d['patient'] ?? '']),
            default              => __('Notification'),
        };
    }
}
