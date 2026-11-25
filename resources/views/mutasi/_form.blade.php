<div class="form-group">
    <label for="id_barang">Barang</label>
    <select id="id_barang" name="id_barang" required class="form-control @error('id_barang') is-invalid @enderror">
        <option value="">-- Pilih barang --</option>
        @foreach ($barangList as $barang)
            <option value="{{ $barang->id }}" @selected(old('id_barang', $mutasi->id_barang) == $barang->id)>
                {{ $barang->kode_barang }} - {{ $barang->nama_barang }} ({{ $barang->satuan }})
            </option>
        @endforeach
    </select>
    @error('id_barang')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="jenis_mutasi">Jenis Mutasi</label>
    @php($jenis = old('jenis_mutasi', $mutasi->jenis_mutasi?->value ?? 'Masuk'))
    <select id="jenis_mutasi" name="jenis_mutasi" required
        class="form-control @error('jenis_mutasi') is-invalid @enderror">
        <option value="Masuk" @selected($jenis === 'Masuk')>Masuk</option>
        <option value="Keluar" @selected($jenis === 'Keluar')>Keluar</option>
    </select>
    @error('jenis_mutasi')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="jumlah">Jumlah</label>
    <input type="number" id="jumlah" name="jumlah" min="1" step="1" required
        value="{{ old('jumlah', $mutasi->jumlah) }}" class="form-control @error('jumlah') is-invalid @enderror">
    @error('jumlah')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="tanggal">Tanggal</label>
    <input type="date" id="tanggal" name="tanggal" required
        value="{{ old('tanggal', $mutasi->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
        class="form-control @error('tanggal') is-invalid @enderror">
    @error('tanggal')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label for="keperluan">Keperluan <small class="text-muted">(opsional)</small></label>
    <textarea id="keperluan" name="keperluan" rows="3" maxlength="1000"
        class="form-control @error('keperluan') is-invalid @enderror">{{ old('keperluan', $mutasi->keperluan) }}</textarea>
    @error('keperluan')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>
