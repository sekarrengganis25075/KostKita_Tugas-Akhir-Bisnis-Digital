@extends('layouts.dash')
@php($editing = $listing->exists)
@section('title', $editing ? 'Ubah Listing' : 'Listing Baru')

@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush

@section('dash')
<div class="page-head"><div><span class="eyebrow">Form seragam</span><h1>{{ $editing ? 'Ubah listing' : 'Listing baru' }}</h1></div><a class="btn btn-ghost" href="{{ route('owner.listings.index') }}">← Kembali</a></div>

<form method="POST" enctype="multipart/form-data" novalidate
      action="{{ $editing ? route('owner.listings.update', $listing) : route('owner.listings.store') }}">
  @csrf @if($editing) @method('PUT') @endif

  <div class="card mb-3">
    <h3>1. Informasi dasar</h3>
    <x-field name="name" label="Nama kost" :value="$listing->name" required placeholder="mis. Kost Melati Telang"/>
    <div class="field"><label>Tipe kost</label>
      <div class="flex gap-1 wrap">
        @foreach(config('kostkita.types') as $k => $l)
          <label class="pick"><input type="radio" name="type" value="{{ $k }}" @checked(old('type', $listing->type) === $k)><span style="padding:.5rem 1.1rem">{{ $l }}</span></label>
        @endforeach
      </div>@error('type')<div class="error-text">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="description">Deskripsi</label>
      <textarea class="textarea @error('description') is-invalid @enderror" id="description" name="description" style="min-height:140px" placeholder="Ceritakan suasana, keunggulan, dan jarak ke kampus…">{{ old('description', $listing->description) }}</textarea>
      @error('description')<div class="error-text">{{ $message }}</div>@enderror</div>
  </div>

  <div class="card mb-3">
    <h3>2. Lokasi</h3>
    <x-field name="address" label="Alamat lengkap" :value="$listing->address" required/>
    <div class="row row-2">
      <x-field name="city" label="Kota / kabupaten" :value="$listing->city" required placeholder="mis. Bangkalan"/>
      <div class="field"><label for="campus_id">Kampus terdekat</label>
        <select class="select" id="campus_id" name="campus_id"><option value="">— Pilih —</option>
          @foreach($campuses as $c)<option value="{{ $c->id }}" @selected(old('campus_id', $listing->campus_id) == $c->id)>{{ $c->short_name }} — {{ $c->city }}</option>@endforeach</select>
        @error('campus_id')<div class="error-text">{{ $message }}</div>@enderror</div>
    </div>
    <span class="label">Titik di peta <span class="muted">(klik peta atau geser pin)</span></span>
    <div id="map-picker" class="map-box"></div>
    <div class="row row-2 mt-1">
      <x-field name="latitude" label="Latitude" :value="$listing->latitude" required inputmode="decimal"/>
      <x-field name="longitude" label="Longitude" :value="$listing->longitude" required inputmode="decimal"/>
    </div>
    <div class="hint">Koordinat dipakai menghitung jarak ke kampus otomatis.</div>
  </div>

  <div class="card mb-3">
    <h3>3. Harga & kamar</h3>
    <div class="row row-3">
      <x-field name="price" label="Harga per bulan" type="number" prefix="Rp" :value="$listing->price" step="10000" min="100000" required/>
      <x-field name="room_size" label="Ukuran kamar (m)" :value="$listing->room_size" placeholder="3x4"/>
      <x-field name="deposit" label="Deposit" type="number" prefix="Rp" :value="$listing->deposit ?? 0" min="0" step="10000" hint="0 = tidak ada"/>
    </div>
    <div class="row row-2">
      <div class="field"><label for="max_occupants">Penghuni per kamar</label>
        <select class="select" id="max_occupants" name="max_occupants">
          <option value="1" @selected((int) old('max_occupants', $listing->max_occupants ?? 1) === 1)>1 orang (sendiri)</option>
          <option value="2" @selected((int) old('max_occupants', $listing->max_occupants ?? 1) === 2)>Bisa berdua (sharing 2 orang)</option>
        </select>
        @error('max_occupants')<div class="error-text">{{ $message }}</div>@enderror</div>
      <x-field name="extra_person_fee" label="Tambahan jika berdua / bulan" type="number" prefix="Rp" :value="$listing->extra_person_fee ?? 0" min="0" step="10000" hint="0 = tanpa biaya tambahan"/>
    </div>
    <div class="row row-2">
      <x-field name="total_rooms" label="Total kamar" type="number" :value="$listing->total_rooms" min="1" max="200" required/>
      <x-field name="available_rooms" label="Kamar kosong saat ini" type="number" :value="$listing->available_rooms" min="0" required/>
    </div>
    <div class="row row-2">
      <x-field name="electricity_fee" label="Biaya listrik / bulan" type="number" prefix="Rp" :value="$listing->electricity_fee ?? 0" min="0" step="5000" hint="0 = sudah termasuk"/>
      <x-field name="water_fee" label="Biaya air / bulan" type="number" prefix="Rp" :value="$listing->water_fee ?? 0" min="0" step="5000" hint="0 = sudah termasuk"/>
    </div>
    <div class="field"><label for="other_costs">Biaya lainnya (opsional)</label>
      <input class="input @error('other_costs') is-invalid @enderror" id="other_costs" name="other_costs" maxlength="500" value="{{ old('other_costs', $listing->other_costs) }}" placeholder="mis. Parkir mobil Rp50.000/bulan">
      @error('other_costs')<div class="error-text">{{ $message }}</div>@enderror</div>
  </div>

  <div class="card mb-3">
    <h3>4. Fasilitas & aturan</h3>
    <div class="pick-grid mb-2">
      @foreach($facilities as $f)
        <label class="pick"><input type="checkbox" name="facilities[]" value="{{ $f->id }}" @checked(in_array($f->id, (array) old('facilities', $selected)))><span>{{ $f->icon }} {{ $f->name }}</span></label>
      @endforeach
    </div>
    @error('facilities')<div class="error-text">{{ $message }}</div>@enderror
    <div class="field"><label for="rules">Aturan kost (satu aturan per baris)</label>
      <textarea class="textarea @error('rules') is-invalid @enderror" id="rules" name="rules" placeholder="Jam malam pukul 22.00&#10;Tamu maksimal pukul 21.00">{{ old('rules', $listing->rules) }}</textarea>
      @error('rules')<div class="error-text">{{ $message }}</div>@enderror</div>
  </div>

  <div class="card mb-3">
    <h3>5. Foto <span class="muted small">(JPG/PNG/WEBP, maks. 2 MB, total {{ config('kostkita.max_photos') }} foto)</span></h3>
    @if($editing && $listing->photos->count())
      <span class="label">Foto saat ini — centang untuk menghapus</span>
      <div class="photo-edit mb-2">
        @foreach($listing->photos as $p)
          <label><img src="{{ $p->url }}" alt=""><input type="checkbox" name="remove_photos[]" value="{{ $p->id }}"><small>{{ $loop->first ? 'Sampul' : 'Foto ' . $loop->iteration }}</small></label>
        @endforeach
      </div>
    @endif
    <div class="field"><label for="photos-input">{{ $editing ? 'Tambah foto baru' : 'Unggah foto (foto pertama jadi sampul)' }}</label>
      <input class="input @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" type="file" id="photos-input" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
      @error('photos')<div class="error-text">{{ $message }}</div>@enderror
      @foreach($errors->get('photos.*') as $msgs)@foreach($msgs as $m)<div class="error-text">{{ $m }}</div>@endforeach @endforeach
      <div id="preview"></div></div>
  </div>

  <div class="flex gap-1 wrap">
    <button class="btn btn-primary btn-lg" type="submit">{{ $editing ? 'Simpan perubahan' : 'Kirim untuk verifikasi' }}</button>
    <a class="btn btn-ghost btn-lg" href="{{ route('owner.listings.index') }}">Batal</a>
  </div>
</form>
@push('scripts')<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>@endpush
@endsection
