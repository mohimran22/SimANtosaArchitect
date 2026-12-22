<x-collapse-card title="Input Absen Tukang" target="tambah-absen-body">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Penetapan tukang untuk proyek ini --}}
    <details class="card mb-3" @if($workers->isEmpty()) open @endif>
        <summary class="card-header fw-bold">Tukang di proyek ini ({{ $workers->count() }})</summary>
        <form action="{{ route('build.workers.assign', $project->id) }}" method="POST" class="card-body">
            @csrf
            <div class="row g-2 mb-3" style="max-height:260px;overflow-y:auto">
                @foreach($allWorkers as $worker)
                    <label class="col-12 col-md-4 form-check ms-2">
                        <input type="checkbox" class="form-check-input" name="workers[]" value="{{ $worker->id }}"
                            @checked($workers->contains('id', $worker->id))>
                        <span class="form-check-label">{{ $worker->user->fullname }}</span>
                    </label>
                @endforeach
            </div>
            <button type="submit" class="btn btn-dark">Simpan daftar tukang</button>
        </form>
    </details>

    {{-- 2. Absensi per tanggal --}}
    <div class="mb-3" style="max-width:240px">
        <label class="form-label fw-bold" for="tglAbsen">Tanggal absensi</label>
        <input type="date" id="tglAbsen" class="form-control" value="{{ $tgl }}" max="{{ now()->toDateString() }}">
    </div>

    @if($absensi->isNotEmpty())
        <div class="alert alert-secondary">Absensi tanggal ini sudah disimpan dan dikunci.</div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Nama</th><th>Peran</th><th>Jam kerja</th><th>Lembur</th></tr></thead>
                <tbody>
                    @foreach($absensi as $a)
                        <tr>
                            <td>{{ $a->worker->user->fullname }}</td>
                            <td>{{ ucfirst($a->kategori) }}</td>
                            <td>{{ $a->jam_kerja - $a->jam_lembur }}</td>
                            <td>{{ (float) $a->jam_lembur }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($workers->isEmpty())
        <p>Pilih dulu tukang yang bekerja di proyek ini, lalu simpan daftarnya.</p>
    @else
        <form action="{{ route('build.attendance.store', $project->id) }}" method="POST" id="absensi">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tgl }}">

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="fw-bold me-2"><span id="hadirCount">0</span>/{{ $workers->count() }} hadir</span>
                <button type="button" class="btn btn-outline-dark" data-aksi="semua">Hadir semua</button>
                <button type="button" class="btn btn-outline-secondary" data-aksi="kosong">Kosongkan</button>
                <input type="search" id="cariTukang" class="form-control w-auto" placeholder="Cari nama">
            </div>

            <div class="list-group mb-3" style="max-height:420px;overflow-y:auto">
                @foreach($workers as $worker)
                    @php
                        $last = $terakhir->get($worker->id);
                        $kat = old("absen.$worker->id.kategori", $last->kategori ?? 'tukang');
                    @endphp
                    <div class="list-group-item d-flex flex-wrap align-items-center gap-3 baris"
                        data-nama="{{ strtolower($worker->user->fullname) }}">
                        <label class="form-check me-auto mb-0">
                            <input type="checkbox" class="form-check-input hadir" value="1"
                                name="absen[{{ $worker->id }}][hadir]" @checked(old("absen.$worker->id.hadir"))>
                            <span class="form-check-label fw-semibold">{{ $worker->user->fullname }}</span>
                        </label>
                        <select name="absen[{{ $worker->id }}][kategori]" class="form-select w-auto kategori">
                            <option value="tukang" @selected($kat === 'tukang')>Tukang</option>
                            <option value="peladen" @selected($kat === 'peladen')>Peladen</option>
                        </select>
                        <div class="input-group" style="width:130px">
                            <input type="number" step="0.5" min="0.5" max="8" class="form-control jam"
                                name="absen[{{ $worker->id }}][jam]" value="{{ old("absen.$worker->id.jam") }}">
                            <span class="input-group-text">jam</span>
                        </div>
                        <div class="input-group" style="width:170px">
                            <span class="input-group-text">Lembur</span>
                            <input type="number" step="0.5" min="0" max="8" class="form-control lembur"
                                name="absen[{{ $worker->id }}][lembur]" value="{{ old("absen.$worker->id.lembur") }}">
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="btn btn-dark"
                onclick="return confirm('Simpan dan kunci absensi tanggal ini?')">Simpan & Kunci</button>
        </form>
    @endif
</x-collapse-card>

@push('js')
<script>
(() => {
    document.getElementById('tglAbsen').addEventListener('change', e => {
        const url = new URL(location.href);
        url.searchParams.set('tgl', e.target.value);
        location.href = url;
    });

    const form = document.getElementById('absensi');
    if (!form) return;

    const rows = [...form.querySelectorAll('.baris')];
    const el = (r, k) => r.querySelector('.' + k);
    const hitung = () => document.getElementById('hadirCount').textContent =
        form.querySelectorAll('.hadir:checked').length;
    const isi = (r, hadir) => {
        el(r, 'hadir').checked = hadir;
        el(r, 'jam').value = hadir ? (el(r, 'jam').value || 8) : '';
        if (!hadir) el(r, 'lembur').value = '';
    };

    form.addEventListener('click', e => {
        const aksi = e.target.dataset.aksi;
        if (!aksi) return;
        rows.forEach(r => isi(r, aksi === 'semua'));
        hitung();
    });

    form.addEventListener('change', e => {
        const row = e.target.closest('.baris');
        if (!row) return;
        if (e.target.classList.contains('hadir')) isi(row, e.target.checked);
        // mengisi jam atau lembur otomatis mencentang hadir
        else if (e.target.matches('.jam, .lembur') && +e.target.value > 0) isi(row, true);
        hitung();
    });

    document.getElementById('cariTukang').addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        rows.forEach(r => r.classList.toggle('d-none', !r.dataset.nama.includes(q)));
    });

    hitung();
})();
</script>
@endpush