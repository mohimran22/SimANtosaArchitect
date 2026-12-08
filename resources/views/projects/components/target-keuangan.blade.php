@php
    $tg    = $tg ?? app(\App\Services\ProjectTargetService::class)->build($project);
    $ps    = $tg['posisi'];
    $jenis = ['omset' => 'Omset', 'cost' => 'Cost', 'profit' => 'Profit'];
    $rp    = fn ($v) => ($v < 0 ? '-' : '') . 'Rp ' . number_format(abs($v), 0, ',', '.');
    $pct   = fn ($v) => number_format($v, 1, ',', '.') . '%';
    $pct2  = fn ($v) => number_format($v, 2, ',', '.') . '%';
    $warna = fn ($v) => $v >= 100 ? 'text-success' : ($v >= 70 ? 'text-warning' : 'text-danger');
    $dash  = '<span class="text-muted">–</span>';
@endphp

<style>
    .pt-tbl th,.pt-tbl td{white-space:nowrap;text-align:right;font-variant-numeric:tabular-nums}
    .pt-tbl th:first-child,.pt-tbl td:first-child{position:sticky;left:0;z-index:1;text-align:left;background:#fff;min-width:160px}
    .pt-tbl thead th:first-child{background:#F6F9F8}
    .pt-tbl .tot{background:#D9EEEA;font-weight:700}
    .pt-tbl .jus{background:#FFF8E1}
    .pt-legend{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-bottom:12px}
    .pt-chip{--c:#000;display:inline-flex;align-items:center;gap:8px;border:1px solid #DCE4E2;background:#fff;border-radius:999px;padding:5px 14px 5px 8px;font-size:13px;font-weight:600;cursor:pointer}
    .pt-chip i{width:14px;height:14px;border-radius:50%;background:var(--c);border:2px solid var(--c)}
    .pt-chip[aria-pressed="false"]{opacity:.55;background:#F6F9F8}
    .pt-chip[aria-pressed="false"] i{background:transparent}
</style>

<div id="target-keuangan" class="step-section">
    <x-collapse-card title="Target & Realisasi Keuangan" target="target-keuangan-body" :sticky="false">

        {{-- Posisi terakhir (minggu laporan terakhir) --}}
        @if($ps['minggu'])
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Sampai M{{ $ps['minggu'] }}</th>@foreach($jenis as $nama)<th class="text-end">{{ $nama }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><b>Target total</b></td>
                            @foreach($jenis as $k => $nama)<td class="text-end">{{ $rp($tg['target'][$k]) }}</td>@endforeach
                        </tr>
                        <tr>
                            <td><b>Target sampai M{{ $ps['minggu'] }}</b><br><small class="text-muted">Kurva rencana {{ $pct($ps['rencana_pct']) }}</small></td>
                            @foreach($jenis as $k => $nama)<td class="text-end">{{ $rp($ps['rencana'][$k]) }}</td>@endforeach
                        </tr>
                        <tr>
                            <td><b>Realisasi sampai M{{ $ps['minggu'] }}</b><br><small class="text-muted">Laporan mingguan {{ $pct($ps['fisik_pct']) }}</small></td>
                            @foreach($jenis as $k => $nama)<td class="text-end">{{ $rp($ps['real'][$k]) }}</td>@endforeach
                        </tr>
                        <tr>
                            <td><b>Selisih</b></td>
                            @foreach($jenis as $k => $nama)
                                @php $d = $ps['real'][$k] - $ps['rencana'][$k]; @endphp
                                <td class="text-end"><b class="{{ $d >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($d) }}</b></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        @else
            <div class="alert alert-secondary">Belum ada laporan mingguan, jadi realisasi belum terhitung.</div>
        @endif

        {{-- Grafik target vs realisasi --}}
        <div class="pt-legend mb-2">
            <div class="btn-group btn-group-sm" id="ptMode" role="group" aria-label="Mode grafik">
                <button type="button" class="btn btn-dark" data-mode="kum">Kumulatif</button>
                <button type="button" class="btn btn-outline-dark" data-mode="minggu">Per minggu</button>
            </div>
        </div>
        <div class="pt-legend" id="ptLegend"></div>
        <div style="height:360px;position:relative" class="mb-4"><canvas id="ptKurva"></canvas></div>

        {{-- Tabel mingguan --}}
        @foreach($jenis as $k => $nama)
            @php
                $weeks   = collect($tg['weeks']);
                $tTotal  = $weeks->sum(fn ($w) => $w['target'][$k]);
                $adaReal = $weeks->contains(fn ($w) => $w['real']);
                $rTotal  = $weeks->filter(fn ($w) => $w['real'])->sum(fn ($w) => $w['real'][$k]);
                $fTotal  = $weeks->filter(fn ($w) => $w['fisik_pct'] !== null)->sum('fisik_pct');
                $targetSampaiLaporan = $ps['minggu'] ? $ps['rencana'][$k] : 0;
            @endphp

            <h4 class="mt-3">{{ $nama }}</h4>
            <div class="table-responsive">
                <table class="table table-sm pt-tbl mb-0">
                    <thead class="table-light">
                        <tr>
                            <th></th>
                            @foreach($tg['weeks'] as $w)
                                <th class="{{ $w['justek'] ? 'jus' : '' }}">{{ $w['label'] }}<br><small class="text-muted fw-normal">{{ $w['range'] }}</small></th>
                            @endforeach
                            <th class="tot">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Gerak rencana (%) --}}
                        <tr>
                            <td><b>Gerak rencana</b><br><small class="text-muted">Kurva S per minggu</small></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{!! $w['justek'] ? $dash : e($pct2($w['rencana_pct'])) !!}</td>
                            @endforeach
                            <td class="tot">{{ $pct2($weeks->sum('rencana_pct')) }}</td>
                        </tr>

                        {{-- Target per minggu --}}
                        <tr>
                            <td><b>Target</b><br><small class="text-muted">per minggu</small></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{!! $w['justek'] ? $dash : e($rp($w['target'][$k])) !!}</td>
                            @endforeach
                            <td class="tot">{{ $rp($tTotal) }}</td>
                        </tr>

                        {{-- Target kumulatif --}}
                        <tr>
                            <td><b>Target kumulatif</b></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{{ $rp($w['target_kum'][$k]) }}</td>
                            @endforeach
                            <td class="tot">{{ $rp($tTotal) }}</td>
                        </tr>

                        {{-- Gerak realisasi (%) --}}
                        <tr>
                            <td><b>Gerak realisasi</b><br><small class="text-muted">laporan mingguan</small></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{!! $w['fisik_pct'] === null ? $dash : e($pct2($w['fisik_pct'])) !!}</td>
                            @endforeach
                            <td class="tot">{!! $adaReal ? e($pct2($fTotal)) : $dash !!}</td>
                        </tr>

                        {{-- Realisasi per minggu --}}
                        <tr>
                            <td><b>{{ $nama }}</b><br><small class="text-muted">realisasi, per minggu</small></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{!! $w['real'] ? e($rp($w['real'][$k])) : $dash !!}</td>
                            @endforeach
                            <td class="tot">{!! $adaReal ? e($rp($rTotal)) : $dash !!}</td>
                        </tr>

                        {{-- Realisasi kumulatif --}}
                        <tr>
                            <td><b>Realisasi kumulatif</b></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">{!! $w['real_kum'] ? e($rp($w['real_kum'][$k])) : $dash !!}</td>
                            @endforeach
                            <td class="tot">{!! $adaReal ? e($rp($rTotal)) : $dash !!}</td>
                        </tr>

                        {{-- Progress = realisasi kumulatif / target kumulatif --}}
                        <tr>
                            <td><b>Progress</b><br><small class="text-muted">realisasi kum. ÷ target kum.</small></td>
                            @foreach($tg['weeks'] as $w)
                                <td class="{{ $w['justek'] ? 'jus' : '' }}">
                                    @if($w['real_kum'] && $w['target_kum'][$k] > 0)
                                        @php $v = $w['real_kum'][$k] / $w['target_kum'][$k] * 100; @endphp
                                        <b class="{{ $warna($v) }}">{{ $pct($v) }}</b>
                                    @else
                                        {!! $dash !!}
                                    @endif
                                </td>
                            @endforeach
                            <td class="tot">
                                @if($adaReal && $targetSampaiLaporan > 0)
                                    @php $v = $rTotal / $targetSampaiLaporan * 100; @endphp
                                    <b class="{{ $warna($v) }}">{{ $pct($v) }}</b>
                                @else
                                    {!! $dash !!}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endforeach
    </x-collapse-card>
    @if($tg['kontrak_berubah'])
        <div class="alert alert-warning">
            Nilai kontrak sekarang Rp {{ number_format($tg['nilai_kontrak'], 0, ',', '.') }}, berbeda dengan omset
            target yang tersimpan (Rp {{ number_format($tg['target']['omset'], 0, ',', '.') }}).
            Buka <b>Atur Target</b> dan simpan ulang supaya angkanya sinkron.
        </div>
    @endif
</div>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('ptKurva');
    if (!el || typeof Chart === 'undefined') return;

    const minggu = @json($tg['weeks']);
    const labels = minggu.map(w => w.label);

    // mode kumulatif memakai *_kum, mode per minggu memakai nilai mingguannya
    const KEY = {
        kum:    {target: 'target_kum', real: 'real_kum', judul: 'Kumulatif (juta Rp)'},
        minggu: {target: 'target',     real: 'real',     judul: 'Per minggu (juta Rp)'},
    };
    const jt = (key, tipe) => minggu.map(w => w[key] ? w[key][tipe] / 1e6 : null);

    const warna = {omset: '#000000', cost: '#C2410C', profit: '#2563EB'};
    const nama  = {omset: 'Omset', cost: 'Cost', profit: 'Profit'};
    const tipeList = Object.keys(warna);

    // urutan dataset tetap: [Target Omset, Realisasi Omset, Target Cost, Realisasi Cost, Target Profit, Realisasi Profit]
    const ds = [];
    tipeList.forEach(t => {
        const sembunyi = t !== 'omset';   // cost & profit diaktifkan lewat chip

        // Target = garis putus-putus, digambar di atas bar
        ds.push({
            type: 'line', label: 'Target ' + nama[t], data: jt(KEY.kum.target, t),
            borderColor: warna[t], backgroundColor: warna[t], borderDash: [5, 4],
            borderWidth: 2, tension: .3, pointRadius: 3, order: 1, hidden: sembunyi
        });

        // Realisasi = bar
        ds.push({
            type: 'bar', label: 'Realisasi ' + nama[t], data: jt(KEY.kum.real, t),
            backgroundColor: warna[t] + 'D9', borderColor: warna[t], borderWidth: 1,
            borderRadius: 4, maxBarThickness: 22, categoryPercentage: .8, barPercentage: .9,
            order: 2, hidden: sembunyi
        });
    });

    const chart = new Chart(el, {
        data: {labels, datasets: ds},
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: {mode: 'index', intersect: false},
            plugins: {
                legend: {display: false},
                tooltip: {callbacks: {
                    title: items => {
                        const w = minggu[items[0].dataIndex];
                        return w.label + ' (' + w.range + ')';
                    },
                    label: c => {
                        const v = Math.round((c.parsed.y || 0) * 1e6);
                        return `${c.dataset.label}: ${v < 0 ? '-' : ''}Rp ${Math.abs(v).toLocaleString('id-ID')}`;
                    }
                }}
            },
            scales: {
                x: {grid: {display: false}},
                y: {ticks: {callback: v => v + ' jt'}, title: {display: true, text: KEY.kum.judul}}
            }
        }
    });

    // Tombol mode: Kumulatif / Per minggu
    document.querySelectorAll('#ptMode button').forEach(btn => {
        btn.addEventListener('click', () => {
            const k = KEY[btn.dataset.mode];

            tipeList.forEach((t, i) => {
                chart.data.datasets[i * 2].data     = jt(k.target, t);
                chart.data.datasets[i * 2 + 1].data = jt(k.real, t);
            });
            chart.options.scales.y.title.text = k.judul;
            chart.update();

            document.querySelectorAll('#ptMode button').forEach(b => {
                const on = b === btn;
                b.classList.toggle('btn-dark', on);
                b.classList.toggle('btn-outline-dark', !on);
            });
        });
    });

    // Legenda kustom: chip tampil/sembunyi per data
    const wrap = document.getElementById('ptLegend');
    chart.data.datasets.forEach((d, i) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'pt-chip';
        b.style.setProperty('--c', d.borderColor);
        b.setAttribute('aria-pressed', chart.isDatasetVisible(i));
        b.innerHTML = '<i></i><span></span>';
        b.lastElementChild.textContent = d.label;
        b.onclick = () => {
            const tampil = !chart.isDatasetVisible(i);
            chart.setDatasetVisibility(i, tampil);
            b.setAttribute('aria-pressed', tampil);
            chart.update();
        };
        wrap.appendChild(b);
    });
});
</script>
@endpush