<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(30),
        ]);
    }

    /** Unread count for the badge (polled by the sidebar). */
    public function count(Request $request)
    {
        $latest = $request->user()->unreadNotifications()->first();

        return [
            'unread' => $request->user()->unreadNotifications()->count(),
            'latest' => $latest ? ['id' => $latest->id, 'text' => self::text($latest->data), 'url' => route('notifications.open', $latest->id)] : null,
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

    public static function text(array $d): string
    {
        return match ($d['kind'] ?? null) {
            'patient_ready'      => __('Serial :n, :name, is ready to see you.', ['n' => $d['serial_no'] ?? '', 'name' => $d['patient'] ?? '']),
            'prescription_ready' => __('Prescription :rx for serial :n, :name, is finalised. Print it and close the visit.', ['rx' => $d['rx_number'] ?? '', 'n' => $d['serial_no'] ?? '', 'name' => $d['patient'] ?? '']),
            default              => __('Notification'),
        };
    }
}
