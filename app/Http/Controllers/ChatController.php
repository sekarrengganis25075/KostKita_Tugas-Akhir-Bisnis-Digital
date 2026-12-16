<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Notifications\GeneralNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /** Daftar percakapan milik user (mahasiswa: kost yang ditanyakan; pemilik: penanya di kost-nya). */
    public function index(Request $request)
    {
        $u = $request->user();
        abort_unless($u->isStudent() || $u->isOwner(), 403);

        $q = Message::with('listing', 'student', 'sender')->latest('id');
        $u->isStudent()
            ? $q->where('student_id', $u->id)
            : $q->whereIn('listing_id', $u->listings()->pluck('id'));

        $threads = $q->get()->groupBy(fn ($m) => $m->listing_id.'-'.$m->student_id)->map(function ($msgs) use ($u) {
            $last = $msgs->first();
            return (object) [
                'listing' => $last->listing, 'student' => $last->student, 'last' => $last,
                'unread'  => $msgs->where('sender_id', '!=', $u->id)->whereNull('read_at')->count(),
            ];
        })->values();

        return view('chat.index', ['threads' => $threads]);
    }

    /** Mahasiswa menekan "Tanya pemilik" di halaman kost. */
    public function start(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($request->user()->isStudent() && $listing->status === 'active', 403);

        return redirect()->route('chat.show', [$listing, $request->user()->id]);
    }

    public function show(Request $request, Listing $listing, int $student)
    {
        $student = $this->authorizeThread($request, $listing, $student);
        $u = $request->user();

        Message::where('listing_id', $listing->id)->where('student_id', $student->id)
            ->where('sender_id', '!=', $u->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('chat.show', [
            'listing'  => $listing->load('owner'),
            'student'  => $student,
            'messages' => $this->messages($listing, $student),
            'unlocked' => $this->unlocked($listing, $student),
            'other'    => $u->id === $student->id ? $listing->owner : $student,
        ]);
    }

    public function store(Request $request, Listing $listing, int $student): RedirectResponse
    {
        $student = $this->authorizeThread($request, $listing, $student);
        $u = $request->user();

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']], [
            'body.required' => 'Tulis pesan dulu.',
            'body.max'      => 'Pesan maksimal 1000 karakter.',
        ]);

        $body = trim($data['body']);
        if (! $this->unlocked($listing, $student)) {
            $body = Message::mask($body);
        }

        Message::create(['listing_id' => $listing->id, 'student_id' => $student->id, 'sender_id' => $u->id, 'body' => $body]);

        $to = $u->id === $student->id ? $listing->owner : $student;
        $to->notify(new GeneralNotice(
            "Pesan baru dari {$u->name}",
            mb_strimwidth($body, 0, 90, '…'),
            route('chat.show', [$listing, $student->id]),
            'sky'
        ));

        return redirect()->route('chat.show', [$listing, $student->id]);
    }

    /** Dipakai polling di halaman chat. */
    public function poll(Request $request, Listing $listing, int $student)
    {
        $student = $this->authorizeThread($request, $listing, $student);
        $u = $request->user();

        Message::where('listing_id', $listing->id)->where('student_id', $student->id)
            ->where('sender_id', '!=', $u->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'html' => view('chat._messages', ['messages' => $this->messages($listing, $student), 'me' => $u->id])->render(),
            'count' => Message::where('listing_id', $listing->id)->where('student_id', $student->id)->count(),
        ]);
    }

    private function messages(Listing $listing, User $student)
    {
        return Message::where('listing_id', $listing->id)->where('student_id', $student->id)->orderBy('id')->get();
    }

    /** Nomor boleh dibagikan hanya setelah pemilik mengonfirmasi booking mahasiswa ini. */
    private function unlocked(Listing $listing, User $student): bool
    {
        return Booking::where('listing_id', $listing->id)->where('user_id', $student->id)->where('status', 'confirmed')->exists();
    }

    private function authorizeThread(Request $request, Listing $listing, int $studentId): User
    {
        $u = $request->user();
        $student = User::where('role', 'student')->findOrFail($studentId);

        abort_unless($u->id === $student->id || $u->id === $listing->user_id, 403);

        return $student;
    }
}
