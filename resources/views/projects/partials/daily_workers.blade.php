@if(! $bolehKelola)
<x-collapse-card title="Kehadiran Tukang" target="tambah-absen-body">
    <form method="GET" action="{{ url()->current() }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        @foreach(request()->except(['dari', 'sampai']) as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <div>
            <label class="form-label" for="dari">Dari</label>
            <input type="date" name="dari" id="dari" class="form-control" value="{{ $dari }}" required>
        </div>
        <div>
            <label class="form-label" for="sampai">Sampai</label>
            <input type="date" name="sampai" id="sampai" class="form-control" value="{{ $sampai }}" required>
        </div>
        <button type="submit" class="btn btn-dark">Tampilkan</button>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead><tr><th>Tanggal</th><th>Foto</th><th>Nama Tukang</th><th>Kehadiran</th></tr></thead>
            <tbody>
                @forelse($kehadiran as $k)
                    <tr>
                        <td>{{ $k['tanggal'] }}</td>
                        <td>
                            @if($k['foto'])
                                <img src="{{ asset('storage/' . $k['foto']) }}" alt="{{ $k['nama'] }}"
                                    class="rounded-circle" width="44" height="44" style="object-fit:cover">
                            @else
                                <span class="avatar rounded-circle">{{ mb_substr($k['nama'], 0, 1) }}</span>
                            @endif
                        </td>
                        <td>{{ $k['nama'] }}</td>
                        <td>{{ $k['hadir'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada absensi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-collapse-card>
@else
<x-collapse-card title="Form Absen Tukang" target="tambah-absen-body">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <style>
        /* HP & tablet: baris absensi jadi 2 kolom yang rata */
        @media (max-width: 991.98px) {
            #absensi .list-group { max-height: none !important; overflow: visible !important; }
            #absensi .baris {
                display: grid !important;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                gap: .5rem .75rem !important;
                align-items: center;
            }
            #absensi .baris > * { width: auto !important; min-width: 0; margin: 0 !important; }
            #absensi .baris > span:not(.total) { justify-self: end; }
            #absensi .baris > .total { grid-column: 1 / -1; text-align: right; }
        }

        @media (max-width: 767.98px) {
            /* tombol absensi & pencarian */
            #absensi [data-aksi] { flex: 1; }
            #cariTukang { width: 100% !important; }

            /* filter riwayat */
            #riwayat form[method="GET"] {
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: .5rem !important;
            }
            #riwayat form[method="GET"] > button,
            #riwayat form[method="GET"] > #cariRiwayat,
            #riwayat form[method="GET"] > .d-flex { grid-column: 1 / -1; width: 100% !important; margin: 0 !important; }
            #riwayat form[method="GET"] > .d-flex > a { flex: 1; justify-content: center; }

            /* tabel riwayat dipadatkan supaya muat tanpa geser */
            #riwayat .card-body { padding: .75rem .5rem; }
            #riwayat .table { min-width: 0 !important; font-size: .75rem; }
            #riwayat .table th, #riwayat .table td { width: auto !important; padding: .4rem .3rem !important; }
            #riwayat .table th { text-transform: none; letter-spacing: 0; white-space: normal; }
            #riwayat .table td .btn { padding: .2rem .35rem; margin-bottom: .15rem; }
        }
    </style>

    {{-- 1. Setting tukang untuk proyek ini --}}
    @php
        [$tersimpan, $belum] = $settings->partition(fn ($s) => $s->upah_jam !== null);
        $belumLengkap = $belum->isNotEmpty();
        $isian = old('setting', $belum->values()->all());
    @endphp
    <details class="card mb-3" @if($settings->isEmpty() || $belumLengkap) open @endif>
        <summary class="card-header fw-bold">Setting Tukang untuk proyek ini ({{ $settings->count() }})</summary>
        <div class="card-body">
        @if($tersimpan->isNotEmpty())
            <div class="table-responsive mb-3">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr><th>Nama Tukang</th><th>Kategori</th><th>Upah</th><th>Upah lembur per jam</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($tersimpan as $s)
                            <tr>
                                <td>{{ $allWorkers->firstWhere('id', $s->worker_id)?->user->fullname }}</td>
                                <td>{{ ucfirst($s->kategori) }}</td>
                                <td>Rp {{ number_format($s->upah_jam * 8, 0, ',', '.') }} / hari</td>
                                <td>Rp {{ number_format($s->upah_lembur, 0, ',', '.') }}</td>
                                <td>
                                    <form action="{{ route('build.workers.assign', $project->id) }}" method="POST"
                                        data-konfirmasi="Keluarkan tukang ini dari proyek?">
                                        @csrf
                                        <input type="hidden" name="keluarkan" value="{{ $s->worker_id }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Keluarkan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form action="{{ route('build.workers.assign', $project->id) }}" method="POST" id="setting"
            data-konfirmasi="Setting yang disimpan tidak bisa diedit. Lanjutkan?">
            @csrf
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn btn-dark" id="tambahSetting">+ Tambah baris</button>
            </div>
            <div id="barisBaru" class="d-none">
            <div class="table-responsive">
                <table class="table table-bordered align-middle" style="min-width:850px">
                    <thead>
                        <tr>
                            <th style="width:32%">Nama Tukang</th>
                            <th style="width:18%">Kategori</th>
                            <th>Upah</th>
                            <th>Upah lembur per jam</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="settingBody"></tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-dark mt-4">Simpan setting tukang</button>
            </div>
        </form>
        </div>

        <template id="settingTemplate">
            <tr>
                <td>
                    <select name="setting[__i__][worker_id]" class="form-select setting-worker" required>
                        <option value="">-- Cari tukang --</option>
                        @foreach($allWorkers->whereNotIn('id', $tersimpan->keys()) as $worker)
                            {{-- upah per jam awal = upah harian / 8 --}}
                            <option value="{{ $worker->id }}"
                                {{-- data-tukang="{{ $worker->salary ? round($worker->salary / 8) : '' }}"
                                data-peladen="{{ $worker->salary_peladen ? round($worker->salary_peladen / 8) : '' }}" --}}
                                data-tukang="{{ $worker->salary }}"
                                data-peladen="{{ $worker->salary_peladen }}"
                                data-lembur="{{ (float) $worker->overtime_rate }}"
                                data-foto="{{ $worker->user->photo ? asset('storage/' . $worker->user->photo) : '' }}">{{ $worker->user->fullname }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="setting[__i__][kategori]" class="form-select kategori">
                        <option value="tukang">Tukang</option>
                        <option value="peladen">Peladen</option>
                    </select>
                </td>
                <td>
                    <div class="input-group">
                        <input type="number" name="setting[__i__][upah_jam]" class="form-control upah-jam" min="0" step="any" required>
                        <span class="input-group-text">/ hari</span>
                    </div>
                </td>
                <td><input type="number" name="setting[__i__][upah_lembur]" class="form-control upah-lembur" min="0" step="any" required></td>
                <td><button type="button" class="btn btn-danger btn-sm hapus">×</button></td>
            </tr>
        </template>
    </details>

    {{-- 2. Absensi per tanggal --}}
    <details class="card mb-3" open>
    <summary class="card-header fw-bold">Input Absen Tukang</summary>
    <div class="card-body">
    <div class="mb-3" style="max-width:240px">
        <label class="form-label fw-bold" for="tglAbsen">Tanggal absensi</label>
        <input type="date" id="tglAbsen" class="form-control" value="{{ $tgl }}" max="{{ now()->toDateString() }}">
    </div>

    @if($absensi->isNotEmpty())
    <div class="alert alert-secondary d-flex flex-wrap align-items-center gap-2">
        <span>Absensi tanggal ini sudah disimpan.</span>
    </div>
    @elseif($workers->isEmpty())
        <p>Isi dulu Setting Tukang untuk proyek ini, lalu simpan.</p>
    @else
        <form action="{{ route('build.attendance.store', $project->id) }}" method="POST" id="absensi" enctype="multipart/form-data"
            data-konfirmasi="Simpan dan kunci absensi tanggal ini?">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tgl }}">

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="fw-bold me-2"><span id="hadirCount">0</span>/{{ $workers->count() }} hadir</span>
                <button type="button" class="btn btn-outline-dark" data-aksi="semua">Hadir semua</button>
                <button type="button" class="btn btn-outline-secondary" data-aksi="kosong">Kosongkan</button>
                <input type="search" id="cariTukang" class="form-control w-auto" placeholder="Cari nama">
            </div>

            <div class="list-group mb-2" style="max-height:420px;overflow-y:auto">
                @foreach($workers as $worker)
                    @php
                        $s = $settings->get($worker->id);
                        $sibuk = in_array($worker->id, $diProyekLain);
                    @endphp
                    <div class="list-group-item d-flex flex-wrap align-items-center gap-3 baris"
                        data-nama="{{ strtolower($worker->user->fullname) }}"
                        data-upah="{{ (float) $s->upah_jam }}"
                        data-upah-lembur="{{ (float) $s->upah_lembur }}">
                        <label class="form-check me-auto mb-0">
                            <input type="checkbox" class="form-check-input hadir" value="1"
                                name="absen[{{ $worker->id }}][hadir]" @checked(old("absen.$worker->id.hadir")) @disabled($sibuk)>
                            <span class="form-check-label fw-semibold">{{ $worker->user->fullname }}</span>
                            @if($sibuk) <small class="text-danger d-block">Sudah diabsen di proyek lain</small> @endif
                        </label>
                        <span style="width:80px">{{ $s->kategori ? ucfirst($s->kategori) : '-' }}</span>
                        @php $isiJam = old("absen.$worker->id.jam"); @endphp
                        <select class="form-select jam" style="width:130px"
                            name="absen[{{ $worker->id }}][jam]" @disabled($sibuk)>
                            <option value="">-</option>
                            <option value="8" @selected($isiJam == 8)>1 hari</option>
                            <option value="4" @selected($isiJam == 4)>½ hari</option>
                        </select>
                        <div class="input-group" style="width:170px">
                            <span class="input-group-text">Lembur</span>
                            <input type="number" step="0.5" min="0" max="8" class="form-control lembur"
                                name="absen[{{ $worker->id }}][lembur]" value="{{ old("absen.$worker->id.lembur") }}" @disabled($sibuk)>
                        </div>
                        <span class="total fw-semibold text-end" style="width:120px">Rp 0</span>
                    </div>
                @endforeach
            </div>
            <div class="text-end fw-bold mb-3">Total upah: <span id="grandTotal">Rp 0</span></div>

            <div class="mb-3">
                <label class="btn btn-outline-dark mb-1">
                    Upload bukti kehadiran
                    <input type="file" name="bukti[]" id="bukti" class="d-none" multiple
                        accept=".jpg,.jpeg,.png,.webp,.pdf">
                </label>
                <div class="small text-muted">Foto atau PDF, maksimal 10 file, 5 MB per file.</div>
                <div class="d-flex flex-wrap gap-2 mt-2" id="daftarBukti"></div>
            </div>

            <button type="submit" class="btn btn-dark">Simpan</button>
        </form>
    @endif
    </div>
    </details>
    {{-- 3. Riwayat & rekap per periode --}}
    <details class="card mb-3" id="riwayat" @if(request()->has('dari')) open @endif>
        <summary class="card-header fw-bold">Riwayat Absensi</summary>
        <div class="card-body">
            <form method="GET" action="{{ url()->current() }}#riwayat" class="d-flex flex-wrap align-items-end gap-2 mb-3">
                @foreach(request()->except(['dari', 'sampai']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label class="form-label" for="dari">Dari</label>
                    <input type="date" name="dari" id="dari" class="form-control" value="{{ $dari }}" required>
                </div>
                <div>
                    <label class="form-label" for="sampai">Sampai</label>
                    <input type="date" name="sampai" id="sampai" class="form-control" value="{{ $sampai }}" required>
                </div>
                <button type="submit" class="btn btn-dark">Tampilkan</button>
                @if($riwayat->isNotEmpty())
                    <input type="search" id="cariRiwayat" class="form-control" style="width:240px"
                        placeholder="Cari nama tukang..." aria-label="Cari nama tukang">
                    <div class="d-flex gap-2 ms-auto">
                        <a href="{{ route('build.attendance.export', [$project->id, 'dari' => $dari, 'sampai' => $sampai, 'format' => 'xlsx']) }}"
                            class="btn btn-dark d-inline-flex align-items-center gap-2">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 3v4a1 1 0 0 0 1 1h4" />
                                <path d="M11.5 21h-4.5a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v5m-5 6h7m-3 -3l3 3l-3 3" />
                            </svg>
                            Ekspor Excel
                        </a>
                        <a href="{{ route('build.attendance.export', [$project->id, 'dari' => $dari, 'sampai' => $sampai, 'format' => 'pdf']) }}"
                            class="btn btn-outline-dark d-inline-flex align-items-center gap-2">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 17h2a2 2 0 0 0 2 -2v-4a2 2 0 0 0 -2 -2h-14a2 2 0 0 0 -2 2v4a2 2 0 0 0 2 2h2" />
                                <path d="M17 9v-4a2 2 0 0 0 -2 -2h-6a2 2 0 0 0 -2 2v4" />
                                <path d="M7 15a2 2 0 0 1 2 -2h6a2 2 0 0 1 2 2v4a2 2 0 0 1 -2 2h-6a2 2 0 0 1 -2 -2l0 -4" />
                            </svg>
                            Cetak
                        </a>
                    </div>
                @endif
            </form>

            @if($riwayat->isEmpty())
                <p class="mb-0">Tidak ada absensi pada periode ini.</p>
            @else
                @php
                    $total = fn ($a) => ($a->jam_kerja - $a->jam_lembur) * $a->upah_jam + $a->jam_lembur * $a->upah_lembur;
                    $mulai = \Carbon\Carbon::parse($project->start_date)->startOfWeek();
                    $perMinggu = $riwayat
                        ->groupBy(fn ($a) => \Carbon\Carbon::parse($a->tanggal)->toDateString())
                        ->groupBy(fn ($g, $t) => intdiv((int) $mulai->diffInDays(\Carbon\Carbon::parse($t)), 7) + 1, true);
                @endphp
                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th width="20">No</th><th>Tanggal</th><th>Jumlah Tukang</th><th>Total Upah</th><th width="120">Aksi</th></tr></thead>
                        @foreach($perMinggu as $minggu => $hari)
                            <tbody>
                                <tr class="table-secondary minggu-absen" style="cursor:pointer">
                                    <td colspan="5" class="fw-bold">
                                        <span class="ikon-minggu">{{ $loop->last ? '▼' : '▶' }}</span>
                                        Minggu ke-{{ $minggu }} ({{ $hari->count() }} Hari Kerja)
                                    </td>
                                </tr>
                                @foreach($hari as $t => $baris)
                                    <tr class="{{ $loop->parent->last ? '' : 'd-none' }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ \Carbon\Carbon::parse($t)->format('d/m/Y') }}</td>
                                        <td>{{ $baris->count() }} orang</td>
                                        <td>Rp {{ number_format($baris->sum($total), 0, ',', '.') }}</td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-dark" title="Detail"
                                                data-bs-toggle="modal" data-bs-target="#absen-{{ $t }}">
                                                <i class="ti ti-eye"></i>
                                            </button>
                                            <form method="POST" class="d-inline"
                                                action="{{ route('build.attendance.destroyTanggal', [$project->id, $t]) }}"
                                                data-konfirmasi="Hapus semua absensi tanggal ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-dark" title="Hapus">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>
                <details class="mb-3" open>
                    <summary class="fw-bold mt-3 mb-2 px-2" style="cursor:pointer">Rekap berdasarkan tukang</summary>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th width="20">No</th><th>Nama Tukang</th><th>Hari Kerja</th>
                                    <th>Lembur (jam)</th><th>Total upah</th><th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="rekapTukang">
                                @foreach($riwayat->groupBy('worker_id') as $workerId => $baris)
                                    <tr data-nama="{{ mb_strtolower($baris->first()->worker->user->fullname) }}" data-total="{{ $baris->sum($total) }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $baris->first()->worker->user->fullname }}</td>
                                        <td>{{ ($baris->sum('jam_kerja') - $baris->sum('jam_lembur')) / 8 }}</td>
                                        <td>{{ (float) $baris->sum('jam_lembur') }}</td>
                                        <td>Rp {{ number_format($baris->sum($total), 0, ',', '.') }}</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-dark" title="Detail"
                                                data-bs-toggle="modal" data-bs-target="#tukang-{{ $workerId }}">
                                                <i class="ti ti-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr id="rekapKosong" class="d-none"><td colspan="6">Nama tukang tidak ditemukan.</td></tr>
                            </tbody>
                            <tfoot>
                                <tr><th colspan="4">Total</th><th id="rekapTotal">Rp {{ number_format($riwayat->sum($total), 0, ',', '.') }}</th><th></th></tr>
                            </tfoot>
                        </table>
                    </div>
                </details>

                @foreach($riwayat->groupBy('worker_id') as $workerId => $baris)
                    <div class="modal fade" id="tukang-{{ $workerId }}" tabindex="-1">
                        <div class="modal-dialog modal-xl modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Detail Absensi {{ $baris->first()->worker->user->fullname }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Tanggal</th><th>Kategori</th><th>Hari</th><th>Upah/hari</th>
                                                    <th>Lembur (jam)</th><th>Lembur/jam</th><th>Total</th><th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($baris as $a)
                                                    <tr>
                                                        <td>{{ \Carbon\Carbon::parse($a->tanggal)->format('d/m/Y') }}</td>
                                                        <td>{{ ucfirst($a->kategori) }}</td>
                                                        <td>{{ ($a->jam_kerja - $a->jam_lembur) / 8 }}</td>
                                                        <td>Rp {{ number_format($a->upah_jam * 8, 0, ',', '.') }}</td>
                                                        <td>{{ (float) $a->jam_lembur }}</td>
                                                        <td>Rp {{ number_format($a->upah_lembur, 0, ',', '.') }}</td>
                                                        <td>Rp {{ number_format($total($a), 0, ',', '.') }}</td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm btn-outline-dark" title="Buka tanggal ini"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#absen-{{ \Carbon\Carbon::parse($a->tanggal)->toDateString() }}">
                                                                <i class="ti ti-pencil"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr><th colspan="6">Total</th><th>Rp {{ number_format($baris->sum($total), 0, ',', '.') }}</th><th></th></tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </details>
    @foreach($riwayat->concat($absensi)->unique('id')->groupBy(fn ($a) => \Carbon\Carbon::parse($a->tanggal)->toDateString()) as $t => $baris)
        <div class="modal fade" id="absen-{{ $t }}" tabindex="-1">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Absensi {{ \Carbon\Carbon::parse($t)->format('d/m/Y') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Nama Tukang</th><th>Kategori</th><th>Hari</th><th>Upah/hari</th>
                                        <th>Lembur (jam)</th><th>Lembur/jam</th><th>Total</th><th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($baris as $a)
                                        @php $normal = $a->jam_kerja - $a->jam_lembur; @endphp
                                        <tr>
                                            <td>{{ $a->worker->user->fullname }}</td>
                                            <td>{{ ucfirst($a->kategori) }}</td>
                                            <td>
                                                <span class="lihat">{{ $normal / 8 }}</span>
                                                <select name="jam" form="edit-{{ $a->id }}" class="form-select ubah d-none" style="width:110px">
                                                    <option value="0" @selected($normal == 0)>-</option>
                                                    <option value="8" @selected($normal == 8)>1 hari</option>
                                                    <option value="4" @selected($normal == 4)>½ hari</option>
                                                </select>
                                            </td>
                                            <td>Rp {{ number_format($a->upah_jam * 8, 0, ',', '.') }}</td>
                                            <td>
                                                <span class="lihat">{{ (float) $a->jam_lembur }}</span>
                                                <input type="number" name="lembur" form="edit-{{ $a->id }}" value="{{ (float) $a->jam_lembur }}"
                                                    class="form-control ubah d-none" style="width:90px" min="0" max="8" step="0.5" required>
                                            </td>
                                            <td>Rp {{ number_format($a->upah_lembur, 0, ',', '.') }}</td>
                                            <td>Rp {{ number_format(($a->jam_kerja - $a->jam_lembur) * $a->upah_jam + $a->jam_lembur * $a->upah_lembur, 0, ',', '.') }}</td>
                                            <td class="text-nowrap">
                                                <form id="edit-{{ $a->id }}" method="POST"
                                                    action="{{ route('build.attendance.update', [$project->id, $a->id]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                </form>
                                                <button type="button" class="btn btn-outline-dark btn-sm lihat" data-edit title="Edit">
                                                    <i class="ti ti-pencil"></i>
                                                </button>
                                                <button type="submit" form="edit-{{ $a->id }}" class="btn btn-dark btn-sm ubah d-none" title="Simpan">
                                                    <i class="ti ti-check"></i>
                                                </button>
                                                <button type="reset" form="edit-{{ $a->id }}" class="btn btn-outline-secondary btn-sm ubah d-none" data-batal title="Batal">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                                <form method="POST" class="d-inline lihat"
                                                    action="{{ route('build.attendance.destroy', [$project->id, $a->id]) }}"
                                                    data-konfirmasi="Hapus absensi tukang ini?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="fw-bold mt-3 mb-2">Bukti kehadiran</div>
                        <div class="d-flex flex-wrap gap-3">
                            @forelse($buktiFiles[$t] ?? [] as $f)
                                @php $pdf = \Illuminate\Support\Str::endsWith(strtolower($f->path), '.pdf'); @endphp
                                <a href="{{ asset('storage/'.$f->path) }}" target="_blank" rel="noopener"
                                    class="text-decoration-none text-reset {{ $pdf ? '' : 'absen-photo' }}"
                                    data-name="{{ $f->nama_asli }}" style="width:150px" title="{{ $f->nama_asli }}">
                                    @if($pdf)
                                        <div class="border rounded shadow-sm d-flex align-items-center justify-content-center fw-bold mb-1"
                                            style="height:112px">PDF</div>
                                    @else
                                        <img src="{{ asset('storage/'.$f->path) }}" alt="{{ $f->nama_asli }}"
                                            class="rounded shadow-sm mb-1" style="width:150px;height:112px;object-fit:cover">
                                    @endif
                                    <small class="d-block text-truncate">{{ $f->nama_asli }}</small>
                                </a>
                            @empty
                                <span class="text-muted">Belum ada bukti.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</x-collapse-card>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // cari nama di rekap per tukang
    const cari = document.getElementById('cariRiwayat');
    // Enter di kotak pencarian tidak boleh mengirim form filter tanggal
    cari?.addEventListener('keydown', e => {
        if (e.key === 'Enter') e.preventDefault();
    });
    cari?.addEventListener('input', e => {
        document.getElementById('rekapTukang').closest('details').open = true;
        const q = e.target.value.trim().toLowerCase();
        let total = 0, tampil = 0;

        document.querySelectorAll('#rekapTukang tr[data-nama]').forEach(r => {
            const cocok = r.dataset.nama.includes(q);
            r.classList.toggle('d-none', !cocok);
            if (cocok) {
                total += +r.dataset.total;
                tampil++;
            }
        });

        document.getElementById('rekapKosong').classList.toggle('d-none', tampil > 0);
        document.getElementById('rekapTotal').textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
    });

    // modal dipindah ke body supaya tidak terjebak di card / details yang tertutup
document.querySelectorAll('.modal[id^="absen-"], .modal[id^="tukang-"]')
    .forEach(m => document.body.appendChild(m));

// bersihkan backdrop yang tertinggal setelah semua modal ditutup
document.addEventListener('hidden.bs.modal', () => {
    setTimeout(() => {
        if (document.querySelector('.modal.show')) return;
        document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }, 300);
});
    // ---- Slider foto bukti ----
    const pv = document.createElement('div');
    pv.className = 'pv-overlay';
    pv.innerHTML = `
        <div class="pv-top">
            <span class="pv-count"></span>
            <span class="pv-name"></span>
            <button type="button" class="pv-close">&times;</button>
        </div>
        <div class="pv-track"></div>
        <button type="button" class="pv-nav pv-prev">&#10094;</button>
        <button type="button" class="pv-nav pv-next">&#10095;</button>
    `;
    const track = pv.querySelector('.pv-track');
    let foto = [];

    const posisi = () => Math.round(track.scrollLeft / track.clientWidth);
    const info = () => {
        const i = posisi();
        if (!foto[i]) return;
        pv.querySelector('.pv-count').textContent = `${i + 1} / ${foto.length}`;
        pv.querySelector('.pv-name').textContent = foto[i].dataset.name;
    };
    const geser = arah => track.scrollBy({ left: arah * track.clientWidth, behavior: 'smooth' });
    const tutup = () => {
        pv.classList.remove('show');
        track.replaceChildren();
    };

    track.addEventListener('scroll', info);
    pv.querySelector('.pv-close').addEventListener('click', tutup);
    pv.querySelector('.pv-prev').addEventListener('click', () => geser(-1));
    pv.querySelector('.pv-next').addEventListener('click', () => geser(1));

    document.addEventListener('click', e => {
        const a = e.target.closest('.absen-photo');
        if (!a) return;
        e.preventDefault();

        const modal = a.closest('.modal');
        modal.appendChild(pv); // di dalam modal supaya tidak bentrok dengan Bootstrap
        modal.addEventListener('hidden.bs.modal', tutup, { once: true });

        foto = [...modal.querySelectorAll('.absen-photo')];
        track.replaceChildren(...foto.map(el => {
            const slide = document.createElement('div');
            slide.className = 'pv-slide';
            const img = document.createElement('img');
            img.src = el.href;
            slide.appendChild(img);
            return slide;
        }));
        pv.classList.add('show');
        track.scrollTo({ left: foto.indexOf(a) * track.clientWidth, behavior: 'instant' });
        info();
    });

    document.addEventListener('keydown', e => {
        if (!pv.classList.contains('show')) return;
        if (e.key === 'Escape') { e.stopPropagation(); tutup(); }
        if (e.key === 'ArrowLeft') geser(-1);
        if (e.key === 'ArrowRight') geser(1);
    }, true);
    document.querySelectorAll('.minggu-absen').forEach(header => {
        header.addEventListener('click', () => {
            const rows = [...header.parentElement.rows].slice(1);
            const buka = rows[0].classList.contains('d-none');
            rows.forEach(r => r.classList.toggle('d-none', !buka));
            header.querySelector('.ikon-minggu').textContent = buka ? '▼' : '▶';
        });
    });
    // konfirmasi untuk semua form yang punya data-konfirmasi
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.dataset.konfirmasi) return;
        e.preventDefault();

        Swal.fire({
            icon: 'warning',
            title: 'Konfirmasi',
            text: form.dataset.konfirmasi,
            showCancelButton: true,
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#1f2937',
        }).then(hasil => {
            if (hasil.isConfirmed) form.submit();
        });
    });

    document.querySelectorAll('[data-edit], [data-batal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const row = btn.closest('tr');
            const edit = btn.hasAttribute('data-edit');
            row.querySelectorAll('.lihat').forEach(x => x.classList.toggle('d-none', edit));
            row.querySelectorAll('.ubah').forEach(x => x.classList.toggle('d-none', !edit));
        });
    });
    document.getElementById('tglAbsen').addEventListener('change', e => {
        const url = new URL(location.href);
        url.searchParams.set('tgl', e.target.value);
        location.href = url;
    });

    // ---- Setting tukang ----
    const body = $('#settingBody');
    const template = document.getElementById('settingTemplate');
    let index = 0;

    function isiUpah(row) {
        const opt = row.find('.setting-worker option:selected');
        row.find('.upah-jam').val(opt.attr('data-' + row.find('.kategori').val()) || '');
        row.find('.upah-lembur').val(opt.attr('data-lembur') || '');
    }

    // foto + nama di daftar dropdown dan di pilihan terpilih
    function tampilTukang(item) {
        if (!item.id) return item.text; // placeholder

        const foto = $(item.element).data('foto');
        const gambar = foto
            ? $('<img>', { src: foto, alt: '' }).css('object-fit', 'cover')
            : $('<span>').text(item.text.trim().charAt(0).toUpperCase())
                .addClass('d-inline-flex align-items-center justify-content-center bg-secondary text-white');
        gambar.addClass('rounded-circle me-2 flex-shrink-0').css({ width: 28, height: 28 });

        return $('<span class="d-flex align-items-center">').append(gambar, $('<span>').text(item.text));
    }

    function tambah(data = {}) {
        const row = $(template.innerHTML.replaceAll('__i__', index++).trim());
        body.append(row);
        row.find('.setting-worker').val(data.worker_id || '');
        row.find('.kategori').val(data.kategori || 'tukang');
        // ditunda supaya tidak ikut diproses $('.select2') dari script lain di halaman ini
        setTimeout(() => row.find('.setting-worker').select2({
            width: '100%',
            templateResult: tampilTukang,
            templateSelection: tampilTukang,
        }));
        $('#barisBaru').removeClass('d-none');
        isiUpah(row);
        if (data.upah_jam != null) row.find('.upah-jam').val(+data.upah_jam);
        if (data.upah_lembur != null) row.find('.upah-lembur').val(+data.upah_lembur);
    }

    $('#tambahSetting').on('click', () => tambah());
    body.on('change', '.setting-worker', function () {
        const dipakai = body.find('.setting-worker').map((i, s) => s.value).get();
        if (this.value && dipakai.filter(v => v === this.value).length > 1) {
            Swal.fire({ icon: 'warning', text: 'Tukang ini sudah ada di tabel.' });
            $(this).val('').trigger('change');
            return;
        }
        isiUpah($(this).closest('tr'));
    });
    body.on('change', '.kategori', function () { isiUpah($(this).closest('tr')); });
    body.on('click', '.hapus', function () { $(this).closest('tr').remove();
        $('#barisBaru').toggleClass('d-none', !body.children().length);
    });

    const isian = Object.values(@json($isian));
    isian.forEach(tambah);

    // ---- Absensi ----
    const form = document.getElementById('absensi');
    if (!form) return;

    const rows = [...form.querySelectorAll('.baris')];
    const el = (r, k) => r.querySelector('.' + k);
    const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function hitung() {
        let grand = 0;
        rows.forEach(r => {
            const total = el(r, 'hadir').checked
                ? el(r, 'jam').value * r.dataset.upah + el(r, 'lembur').value * r.dataset.upahLembur
                : 0;
            el(r, 'total').textContent = rupiah(total);
            grand += total;
        });
        document.getElementById('grandTotal').textContent = rupiah(grand);
        document.getElementById('hadirCount').textContent = form.querySelectorAll('.hadir:checked').length;
    }

    function isi(r, hadir) {
        if (el(r, 'hadir').disabled) return;
        el(r, 'hadir').checked = hadir;
        if (!hadir) el(r, 'jam').value = el(r, 'lembur').value = '';
        else if (el(r, 'jam').value === '') el(r, 'jam').value = 8;
    }

    form.addEventListener('click', e => {
        const aksi = e.target.dataset.aksi;
        if (!aksi) return;
        rows.forEach(r => isi(r, aksi === 'semua'));
        hitung();
    });

    form.addEventListener('input', e => {
        const r = e.target.closest('.baris');
        if (r && e.target.matches('.jam, .lembur') && +e.target.value > 0) el(r, 'hadir').checked = true;
        hitung();
    });

    form.addEventListener('change', e => {
        if (e.target.classList.contains('hadir')) isi(e.target.closest('.baris'), e.target.checked);
        hitung();
    });

    let urlPreview = [];
    document.getElementById('bukti').addEventListener('change', e => {
        urlPreview.forEach(URL.revokeObjectURL);
        urlPreview = [];

        document.getElementById('daftarBukti').replaceChildren(...[...e.target.files].map(file => {
            const url = URL.createObjectURL(file);
            urlPreview.push(url);

            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.className = 'border rounded p-1 text-center small text-truncate';
            link.style.width = '130px';
            link.title = file.name;

            const isi = document.createElement(file.type.startsWith('image/') ? 'img' : 'div');
            isi.className = 'rounded mb-1';
            isi.style.cssText = 'width:100%;height:100px';
            if (isi.tagName === 'IMG') {
                isi.src = url;
                isi.alt = file.name;
                isi.style.objectFit = 'cover';
            } else {
                isi.textContent = 'PDF';
                isi.classList.add('bg-light', 'd-flex', 'align-items-center', 'justify-content-center', 'fw-bold');
            }

            const nama = document.createElement('div');
            nama.className = 'text-truncate';
            nama.textContent = file.name;

            link.append(isi, nama);
            return link;
        }));
    });

    document.getElementById('cariTukang').addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        rows.forEach(r => r.classList.toggle('d-none', !r.dataset.nama.includes(q)));
    });

    hitung();
});
</script>
@endpush
@endif