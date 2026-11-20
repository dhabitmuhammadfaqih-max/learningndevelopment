<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

/**
 * Halaman & endpoint inbox notifikasi in-app.
 *
 * Semua route di sini WAJIB lewat middleware 'auth' (didaftarkan di
 * routes/web.php) dan selalu discope ke user yang sedang login - user
 * tidak pernah bisa lihat/ubah notifikasi milik user lain.
 */
class NotificationController extends Controller
{
    /**
     * Halaman daftar notifikasi (dipaginasi terbaru dulu).
     */
    public function index(Request $request)
    {
        $query = Notification::forUser($request->user()->id)->latest();

        // Filter hanya untuk HRD (pencarian teks, status baca, rentang
        // tanggal). Role lain selalu melihat daftar penuh seperti biasa.
        $isHrd = $request->user()->role === 'hrd';
        $filters = ['q' => '', 'status' => '', 'dari' => '', 'sampai' => ''];

        if ($isHrd) {
            $filters['q']      = trim((string) $request->query('q', ''));
            $filters['status'] = in_array($request->query('status'), ['belum', 'sudah'], true)
                ? $request->query('status')
                : '';
            $filters['dari']   = $this->validDate($request->query('dari'));
            $filters['sampai'] = $this->validDate($request->query('sampai'));

            if ($filters['q'] !== '') {
                $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)->orWhere('body', 'like', $like);
                });
            }

            if ($filters['status'] === 'belum') {
                $query->whereNull('read_at');
            } elseif ($filters['status'] === 'sudah') {
                $query->whereNotNull('read_at');
            }

            if ($filters['dari'] !== '') {
                $query->whereDate('created_at', '>=', $filters['dari']);
            }
            if ($filters['sampai'] !== '') {
                $query->whereDate('created_at', '<=', $filters['sampai']);
            }
        }

        $notifications = $query->paginate(20)->withQueryString();

        return view('notifications.index', compact('notifications', 'isHrd', 'filters'));
    }

    /** Tanggal Y-m-d yang valid, selain itu string kosong. */
    private function validDate($value): string
    {
        $value = (string) $value;

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : '';
    }

    /**
     * Dipanggil lewat AJAX oleh dropdown lonceng di topbar - jumlah belum
     * dibaca + beberapa notifikasi terbaru untuk preview cepat tanpa
     * pindah halaman.
     */
    public function preview(Request $request)
    {
        $userId = $request->user()->id;

        return response()->json([
            'unread_count' => Notification::forUser($userId)->unread()->count(),
            'items' => Notification::forUser($userId)
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (Notification $n) => [
                    'id'       => $n->id,
                    'title'    => $n->title,
                    'body'     => \Illuminate\Support\Str::limit($n->body, 90),
                    'url'      => $n->url,
                    'is_read'  => $n->isRead(),
                    'time_ago' => $n->created_at->diffForHumans(),
                ]),
        ]);
    }

    /**
     * Tandai satu notifikasi sudah dibaca (dipanggil saat notifikasi
     * di-klik, sebelum redirect ke $notification->url).
     */
    public function markRead(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();

        return response()->json(['message' => 'Ditandai sudah dibaca.']);
    }

    /**
     * Tandai SEMUA notifikasi milik user ini sudah dibaca.
     */
    public function markAllRead(Request $request)
    {
        Notification::forUser($request->user()->id)
            ->unread()
            ->update(['read_at' => now()]);

        return back()->with('success', true);
    }
}
