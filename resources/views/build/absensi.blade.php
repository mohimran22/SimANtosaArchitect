@php
    // Excel butuh angka asli supaya bisa dijumlah, PDF pakai format Rupiah
    $uang = fn ($n) => $excel ? round($n) : 'Rp ' . number_format($n, 0, ',', '.');
    $grand = 0;
@endphp
<style>
    body { font-family: sans-serif; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #000; padding: 5px; }
    thead th { background: #eee; }
    .angka { text-align: right; }
</style>

@php $grand = 0; @endphp

<table>
    <thead>
        <tr><th colspan="8">Absensi Tukang - {{ $project->project_name }}</th></tr>
        <tr>
            <th colspan="8">
                Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }}
                s.d. {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
            </th>
        </tr>
        <tr>
            <th>Tanggal</th>
            <th>Nama Tukang</th>
            <th>Kategori</th>
            <th>Hari</th>
            <th>Upah/hari</th>
            <th>Lembur (jam)</th>
            <th>Lembur/jam</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($absensi as $a)
            @php
                $normal = $a->jam_kerja - $a->jam_lembur;
                $total = $normal * $a->upah_jam + $a->jam_lembur * $a->upah_lembur;
                $grand += $total;
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($a->tanggal)->format('d/m/Y') }}</td>
                <td>{{ $a->worker->user->fullname }}</td>
                <td>{{ ucfirst($a->kategori) }}</td>
                <td class="angka">{{ $normal / 8 }}</td>
                <td class="angka">Rp {{ number_format($a->upah_jam * 8, 0, ',', '.') }}</td>
                <td class="angka">{{ (float) $a->jam_lembur }}</td>
                <td class="angka">Rp {{ number_format($a->upah_lembur, 0, ',', '.') }}</td>
                <td class="angka">Rp {{ number_format($total, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr>
            <th colspan="7" class="angka">Total</th>
            <th class="angka">Rp {{ number_format($grand, 0, ',', '.') }}</th>
        </tr>
    </tbody>
</table>