@php
    $useOldInput = old('_form') === $formKey;
    $fieldValue = static function (string $field, $fallback = '') use ($useOldInput) {
        return $useOldInput ? old($field, $fallback) : $fallback;
    };
    $value = static fn (string $field, $fallback = '') => $fieldValue($field, $fallback);
    $get = static fn (string $field, $fallback = '') => data_get($branch, $field, $fallback);
@endphp

<div class="branch-form-grid">
    <label class="branch-field" for="{{ $formKey }}-nama">
        <span>Nama Cabang</span>
        <input id="{{ $formKey }}-nama" type="text" name="nama_kantor" maxlength="20" value="{{ $value('nama_kantor', $get('nama_kantor')) }}" required>
        @error('nama_kantor')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-company">
        <span>Perusahaan</span>
        <select id="{{ $formKey }}-company" name="id_perusahaan" required>
            <option value="">Pilih perusahaan</option>
            @foreach ($companies as $company)
            <option value="{{ $company->id_perusahaan }}" @selected((string) $value('id_perusahaan', $get('id_perusahaan')) === (string) $company->id_perusahaan)>
                {{ $company->nama_perusahaan }}
            </option>
            @endforeach
        </select>
        @error('id_perusahaan')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-status">
        <span>Status</span>
        <select id="{{ $formKey }}-status" name="status_aktif" required>
            @foreach (['Aktif', 'Tidak_Aktif'] as $status)
            <option value="{{ $status }}" @selected($value('status_aktif', $get('status_aktif', 'Aktif')) === $status)>
                {{ str_replace('_', ' ', $status) }}
            </option>
            @endforeach
        </select>
        @error('status_aktif')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-phone">
        <span>Nomor Telepon</span>
        <input id="{{ $formKey }}-phone" type="text" name="no_telp_kantor" maxlength="13" value="{{ $value('no_telp_kantor', $get('no_telp_kantor')) }}" required>
        @error('no_telp_kantor')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-timezone">
        <span>Zona Waktu</span>
        <input id="{{ $formKey }}-timezone" type="text" name="zona_waktu" maxlength="50" placeholder="Asia/Jakarta" value="{{ $value('zona_waktu', $get('zona_waktu', 'Asia/Jakarta')) }}" required>
        @error('zona_waktu')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field branch-field--wide" for="{{ $formKey }}-address">
        <span>Alamat</span>
        <textarea id="{{ $formKey }}-address" name="alamat_kantor" maxlength="255" rows="2" required>{{ $value('alamat_kantor', $get('alamat_kantor')) }}</textarea>
        @error('alamat_kantor')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-latitude">
        <span>Latitude</span>
        <input id="{{ $formKey }}-latitude" type="number" name="latitude" step="any" min="-90" max="90" value="{{ $value('latitude', $get('latitude')) }}" required>
        @error('latitude')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-longitude">
        <span>Longitude</span>
        <input id="{{ $formKey }}-longitude" type="number" name="longitude" step="any" min="-180" max="180" value="{{ $value('longitude', $get('longitude')) }}" required>
        @error('longitude')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-radius">
        <span>Radius Presensi (meter)</span>
        <input id="{{ $formKey }}-radius" type="number" name="radius" min="1" max="100000" value="{{ $value('radius', $get('radius', 100)) }}" required>
        @error('radius')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-start">
        <span>Jam Masuk</span>
        <input id="{{ $formKey }}-start" type="time" name="jam_masuk" value="{{ $value('jam_masuk', substr((string) $get('jam_masuk'), 0, 5)) }}">
        @error('jam_masuk')<small>{{ $message }}</small>@enderror
    </label>

    <label class="branch-field" for="{{ $formKey }}-end">
        <span>Jam Keluar</span>
        <input id="{{ $formKey }}-end" type="time" name="jam_keluar" value="{{ $value('jam_keluar', substr((string) $get('jam_keluar'), 0, 5)) }}">
        @error('jam_keluar')<small>{{ $message }}</small>@enderror
    </label>
</div>
