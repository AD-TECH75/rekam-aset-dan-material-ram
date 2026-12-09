<div class="form-group">
    <label for="kode_barang">Kode Barang</label>
    <input type="text" id="kode_barang" name="kode_barang" maxlength="50" required
        value="{{ old('kode_barang', $barang->kode_barang) }}"
        class="form-control @error('kode_barang') is-invalid @enderror">
    @error('kode_barang')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="nama_barang">Nama Barang</label>
    <input type="text" id="nama_barang" name="nama_barang" maxlength="150" required
        value="{{ old('nama_barang', $barang->nama_barang) }}"
        class="form-control @error('nama_barang') is-invalid @enderror">
    @error('nama_barang')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="satuan">Satuan</label>
    <input type="text" id="satuan" name="satuan" maxlength="30" required placeholder="contoh: pcs, box, rim"
        value="{{ old('satuan', $barang->satuan) }}" class="form-control @error('satuan') is-invalid @enderror">
    @error('satuan')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="stok_minimum">Stok Minimum</label>
    <input type="number" id="stok_minimum" name="stok_minimum" min="0" step="1"
        value="{{ old('stok_minimum', $barang->stok_minimum ?? 0) }}"
        class="form-control @error('stok_minimum') is-invalid @enderror">
    @error('stok_minimum')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

@if (! $barang->exists)
    <div class="form-group">
        <label for="stok_awal">Jumlah Barang Saat Ini</label>
        <input type="number" id="stok_awal" name="stok_awal" min="0" step="1"
            value="{{ old('stok_awal', 0) }}"
            class="form-control @error('stok_awal') is-invalid @enderror">
        @error('stok_awal')
            <span class="invalid-feedback">{{ $message }}</span>
        @enderror
        <small class="form-text text-muted">Jika lebih dari 0, otomatis dicatat sebagai mutasi barang masuk awal.</small>
    </div>
@endif
