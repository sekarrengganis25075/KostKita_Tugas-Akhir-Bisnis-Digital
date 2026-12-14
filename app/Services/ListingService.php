<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Notifications\GeneralNotice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ListingService
{
    /** @param array<int, UploadedFile> $files */
    public function storePhotos(Listing $listing, array $files): void
    {
        $sort = (int) $listing->photos()->max('sort');

        foreach ($files as $file) {
            $listing->photos()->create([
                'path' => $file->store('listings', 'public'),
                'sort' => ++$sort,
            ]);
        }
    }

    public function deletePhoto(ListingPhoto $photo): void
    {
        if (! str_starts_with($photo->path, 'seed/')) {
            Storage::disk('public')->delete($photo->path);
        }
        $photo->delete();
    }

    public function deleteAllPhotos(Listing $listing): void
    {
        foreach ($listing->photos as $photo) {
            $this->deletePhoto($photo);
        }
    }

    /** Fitur "notifikasi kamar tersedia": kabari mahasiswa yang menyimpan kost ini ketika kamar kosong kembali. */
    public function notifyIfRoomAvailable(Listing $listing, int $previousAvailable): void
    {
        if ($previousAvailable > 0 || $listing->available_rooms <= 0 || $listing->status !== 'active') {
            return;
        }

        foreach ($listing->favoritedBy as $student) {
            $student->notify(new GeneralNotice(
                'Kamar tersedia lagi!',
                "{$listing->name} sekarang punya {$listing->available_rooms} kamar kosong. Yuk segera cek sebelum penuh.",
                route('listings.show', $listing),
                'mint'
            ));
        }
    }
}
