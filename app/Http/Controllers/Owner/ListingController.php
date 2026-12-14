<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Campus;
use App\Models\Facility;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use App\Notifications\GeneralNotice;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(private ListingService $service)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('owner.listings.index', [
            'listings' => $user->listings()->with('photos', 'facilities')->withCount('bookings')->latest()->get(),
            'limit'    => $user->planConfig()['max_listings'],
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();

        if ($user->listings()->count() >= $user->planConfig()['max_listings']) {
            return redirect()->route('owner.listings.index')
                ->with('error', 'Batas listing paket ' . $user->planConfig()['label'] . ' sudah tercapai. Upgrade paket untuk menambah listing.');
        }

        return view('owner.listings.form', $this->formData(new Listing(['available_rooms' => 1, 'total_rooms' => 1, 'type' => 'campur'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->listings()->count() >= $user->planConfig()['max_listings']) {
            return redirect()->route('owner.listings.index')->with('error', 'Batas listing paketmu sudah tercapai.');
        }

        $data = $request->validate($this->rules(true), $this->messages());

        $listing = $user->listings()->create($this->clean($data) + ['status' => 'pending']);

        $listing->facilities()->sync($data['facilities'] ?? []);
        $this->service->storePhotos($listing, $request->file('photos', []));

        foreach (User::where('role', 'admin')->get() as $admin) {
            $admin->notify(new GeneralNotice(
                'Listing baru menunggu verifikasi',
                "{$user->name} mengunggah \"{$listing->name}\".",
                route('admin.listings.index', ['status' => 'pending']),
                'butter'
            ));
        }

        return redirect()->route('owner.listings.index')
            ->with('success', 'Listing tersimpan dan dikirim ke admin untuk diverifikasi. Biasanya selesai dalam 1×24 jam.');
    }

    public function edit(Request $request, Listing $listing)
    {
        $this->own($request, $listing);
        $listing->load('photos', 'facilities');

        return view('owner.listings.form', $this->formData($listing));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $this->own($request, $listing);

        $data = $request->validate($this->rules(false), $this->messages());

        // Hapus foto yang dicentang + validasi jumlah foto akhir (min 1, maks sesuai konfigurasi)
        $remove = $listing->photos()->whereIn('id', (array) $request->input('remove_photos', []))->get();
        $newFiles = $request->file('photos', []);
        $finalCount = $listing->photos()->count() - $remove->count() + count($newFiles);

        if ($finalCount < 1) {
            return back()->withInput()->withErrors(['photos' => 'Minimal harus ada 1 foto.']);
        }
        if ($finalCount > config('kostkita.max_photos')) {
            return back()->withInput()->withErrors(['photos' => 'Maksimal ' . config('kostkita.max_photos') . ' foto per listing.']);
        }

        $previousAvailable = $listing->available_rooms;

        $listing->fill($this->clean($data));
        if ($listing->status === 'rejected') {
            $listing->status = 'pending';       // diajukan ulang setelah perbaikan
            $listing->admin_note = null;
        }
        $listing->save();

        $listing->facilities()->sync($data['facilities'] ?? []);
        foreach ($remove as $photo) {
            $this->service->deletePhoto($photo);
        }
        $this->service->storePhotos($listing, $newFiles);
        $this->service->notifyIfRoomAvailable($listing->fresh(), $previousAvailable);

        return redirect()->route('owner.listings.index')->with('success', 'Listing diperbarui.');
    }

    /** Ubah cepat jumlah kamar kosong dari dashboard (memicu notifikasi ke peminat). */
    public function availability(Request $request, Listing $listing): RedirectResponse
    {
        $this->own($request, $listing);

        $data = $request->validate([
            'available_rooms' => ['required', 'integer', 'min:0', 'lte:' . $listing->total_rooms],
        ], [
            'available_rooms.lte' => 'Kamar kosong tidak boleh melebihi total kamar (' . $listing->total_rooms . ').',
        ]);

        $previous = $listing->available_rooms;
        $listing->update($data);
        $this->service->notifyIfRoomAvailable($listing->fresh(), $previous);

        return back()->with('success', 'Ketersediaan kamar "' . $listing->name . '" diperbarui.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $this->own($request, $listing);

        $hasActive = Booking::where('listing_id', $listing->id)->whereIn('status', ['pending_payment', 'paid', 'confirmed'])->exists();
        if ($hasActive) {
            return back()->with('error', 'Listing masih punya booking aktif. Selesaikan atau tolak dulu sebelum menghapus.');
        }

        $this->service->deleteAllPhotos($listing->load('photos'));
        $listing->delete();

        return redirect()->route('owner.listings.index')->with('success', 'Listing dihapus.');
    }

    /** Buang field non-kolom dan ubah biaya kosong menjadi 0 (kolom NOT NULL). */
    private function clean(array $data): array
    {
        $row = collect($data)->except(['facilities', 'photos'])->all();
        foreach (['deposit', 'electricity_fee', 'water_fee', 'extra_person_fee'] as $k) {
            $row[$k] = (int) ($row[$k] ?? 0);
        }
        $row['max_occupants'] = (int) ($row['max_occupants'] ?? 1) ?: 1;
        if ($row['max_occupants'] < 2) {
            $row['extra_person_fee'] = 0;
        }
        if (isset($row['room_size'])) {
            $row['room_size'] = str_replace(',', '.', $row['room_size']);
        }

        return $row;
    }

    private function own(Request $request, Listing $listing): void
    {
        abort_unless($listing->user_id === $request->user()->id, 404);
    }

    private function formData(Listing $listing): array
    {
        return [
            'listing'    => $listing,
            'campuses'   => Campus::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'selected'   => $listing->exists ? $listing->facilities->pluck('id')->all() : [],
        ];
    }

    private function rules(bool $creating): array
    {
        return [
            'name'            => ['required', 'string', 'min:5', 'max:120'],
            'type'            => ['required', 'in:putra,putri,campur'],
            'description'     => ['required', 'string', 'min:30', 'max:3000'],
            'address'         => ['required', 'string', 'max:255'],
            'city'            => ['required', 'string', 'max:80'],
            'campus_id'       => ['nullable', 'exists:campuses,id'],
            'latitude'        => ['required', 'numeric', 'between:-90,90'],
            'longitude'       => ['required', 'numeric', 'between:-180,180'],
            'price'           => ['required', 'integer', 'min:100000', 'max:20000000'],
            'room_size'       => ['nullable', 'string', 'max:20', 'regex:/^\d+([.,]\d+)?\s?[xX×]\s?\d+([.,]\d+)?$/'],
            'max_occupants'   => ['nullable', 'integer', 'between:1,2'],
            'extra_person_fee' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'total_rooms'     => ['required', 'integer', 'between:1,200'],
            'available_rooms' => ['required', 'integer', 'min:0', 'lte:total_rooms'],
            'deposit'         => ['nullable', 'integer', 'min:0', 'max:20000000'],
            'electricity_fee' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'water_fee'       => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'other_costs'     => ['nullable', 'string', 'max:500'],
            'rules'           => ['nullable', 'string', 'max:1500'],
            'facilities'      => ['nullable', 'array'],
            'facilities.*'    => ['integer', 'exists:facilities,id'],
            'photos'          => $creating ? ['required', 'array', 'min:1', 'max:' . config('kostkita.max_photos')] : ['nullable', 'array', 'max:' . config('kostkita.max_photos')],
            'photos.*'        => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function messages(): array
    {
        return [
            'photos.required'         => 'Unggah minimal 1 foto kamar/kost.',
            'photos.*.image'          => 'Setiap foto harus berupa gambar.',
            'photos.*.mimes'          => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photos.*.max'            => 'Ukuran tiap foto maksimal 2 MB.',
            'room_size.regex'         => 'Format ukuran kamar seperti 3x4 atau 3,5x4.',
            'available_rooms.lte'     => 'Kamar kosong tidak boleh melebihi total kamar.',
            'price.min'               => 'Harga minimal Rp100.000 per bulan.',
        ];
    }
}
