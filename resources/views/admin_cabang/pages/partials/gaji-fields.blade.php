@php
    $gaji = $gaji ?? null;
    $prefix = $prefix ?? 'gaji';
    $fields = [
        ['name' => 'gaji_pokok', 'column' => 'gaji_pokok', 'label' => 'Gaji Pokok', 'required' => true],
        ['name' => 'bonus_penjualan', 'column' => '_kinerja', 'label' => 'Bonus Penjualan'],
        ['name' => 'tunjab_terhitung', 'column' => 'tunjab_terhitung', 'label' => 'Tunjangan Jabatan'],
        ['name' => 'lainnya', 'column' => '_lainnya', 'label' => 'Tunjangan Lainnya'],
        ['name' => 'potongan_pajak', 'column' => 'potongan_pajak', 'label' => 'Potongan Pajak'],
        ['name' => 'potongan_absen', 'column' => 'potongan_absen', 'label' => 'Potongan Kehadiran'],
        ['name' => 'kasbon', 'column' => 'kasbon', 'label' => 'Kasbon'],
        ['name' => 'BPJS_kesehatan', 'column' => 'BPJS_kesehatan', 'label' => 'BPJS Kesehatan'],
        ['name' => 'BPJS_ketenagakerjaan', 'column' => 'BPJS_ketenagakerjaan', 'label' => 'BPJS Ketenagakerjaan'],
    ];
@endphp

@foreach ($fields as $field)
<div class="gaji-form__field">
    <label for="{{ $prefix }}-{{ $field['name'] }}">{{ $field['label'] }}</label>
    <input
        id="{{ $prefix }}-{{ $field['name'] }}"
        name="{{ $field['name'] }}"
        type="number"
        min="0"
        step="0.01"
        inputmode="decimal"
        value="{{ old($field['name'], $gaji ? $gaji->{$field['column']} : '') }}"
        {{ !empty($field['required']) ? 'required' : '' }}>
</div>
@endforeach

<div class="gaji-form__field">
    <label for="{{ $prefix }}-status_gaji">Status</label>
    <select id="{{ $prefix }}-status_gaji" name="status_gaji" required>
        @foreach (['Draft' => 'Draft', 'Pending' => 'Tertunda', 'Paid' => 'Diserahkan', 'Cancelled' => 'Dibatalkan'] as $value => $label)
        <option value="{{ $value }}" {{ old('status_gaji', $gaji->status_gaji ?? 'Draft') === $value ? 'selected' : '' }}>
            {{ $label }}
        </option>
        @endforeach
    </select>
</div>
