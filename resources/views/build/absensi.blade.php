@php
    // Excel butuh angka asli supaya bisa dijumlah, PDF pakai format Rupiah
    $uang = fn ($n) => $excel ? round($n) : 'Rp ' . number_format($n, 0, ',', '.');
    $grand = 0;
@endphp
<style>
    body { font-family: dejavusans; font-size: 9px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #000; padding: 3px; text-align: center; vertical-align: middle; }
    th { background: #eee; }
    .nama { text-align: left; }
    .angka { text-align: right; white-space: nowrap; }
    .tanda { font-size: 15px; font-weight: bold; }
    .hadir { background: #8fd19e; }
    .setengah { background: #ffd966; }
    .absen { background: #f4a6a6; color: #c00000; }
</style>

@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $hasil = collect($baris);

    // bagian kolom tanggal 38%-60%, sisanya untuk nama dan angka
    $lebarSemuaTanggal = min(60, max(38, count($tanggal) * 2));
    $lebarTanggal = $lebarSemuaTanggal / count($tanggal);
    $skala = (100 - $lebarSemuaTanggal) / 62;
@endphp

<h3>Absensi Tukang - {{ $project->project_name }}</h3>
<p>Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}</p>

<table>
    <thead>
        <tr>
            <th class="nama" width="{{ 15 * $skala }}%">Nama Tukang</th>
            @foreach($tanggal as $t)
                <th width="{{ $lebarTanggal }}%">{{ \Carbon\Carbon::parse($t)->format('d/m') }}</th>
            @endforeach
            <th width="{{ 7 * $skala }}%">Total Hari</th>
            <th width="{{ 11 * $skala }}%">Upah</th>
            <th width="{{ 7 * $skala }}%">Lembur (jam)</th>
            <th width="{{ 11 * $skala }}%">Upah Lembur</th>
            <th width="{{ 11 * $skala }}%">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($baris as $b)
            <tr>
                <td class="nama">{{ $b['nama'] }}</td>
                    @foreach($tanggal as $t)
                        @php
                            [$simbol, $kelas] = [
                                '☑' => ['✔', 'hadir'],
                                '½' => ['½', 'setengah'],
                                '☐' => ['✘', 'absen'],
                                '-' => ['-', ''],
                            ][$b['tanda'][$t]];
                        @endphp
                        <td class="tanda {{ $kelas }}">{{ $simbol }}</td>
                    @endforeach
                <td>{{ $b['hari'] }}</td>
                <td class="angka">{{ $rp($b['upah']) }}</td>
                <td>{{ $b['jamLembur'] }}</td>
                <td class="angka">{{ $rp($b['upahLembur']) }}</td>
                <td class="angka">{{ $rp($b['upah'] + $b['upahLembur']) }}</td>
            </tr>
        @endforeach
        <tr>
            <th class="nama" colspan="{{ count($tanggal) + 1 }}">Total</th>
            <th>{{ $hasil->sum('hari') }}</th>
            <th class="angka">{{ $rp($hasil->sum('upah')) }}</th>
            <th>{{ $hasil->sum('jamLembur') }}</th>
            <th class="angka">{{ $rp($hasil->sum('upahLembur')) }}</th>
            <th class="angka">{{ $rp($hasil->sum('upah') + $hasil->sum('upahLembur')) }}</th>
        </tr>
    </tbody>
</table>

<p>✔ = 1 hari &nbsp;&nbsp; ½ = setengah hari &nbsp;&nbsp; <span style="color:#c00000">✘</span> = tidak masuk &nbsp;&nbsp; - = belum berjalan</p>