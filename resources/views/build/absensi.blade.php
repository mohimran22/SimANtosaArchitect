@php
    // Excel butuh angka asli supaya bisa dijumlah, PDF pakai format Rupiah
    $uang = fn ($n) => $excel ? round($n) : 'Rp ' . number_format($n, 0, ',', '.');
    $grand = 0;
@endphp
<style>
    body { font-family: sans-serif; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #333; padding: 5px; }
    .angka { text-align: right; }
</style>
<table>
    <thead>
        <tr><th colspan="8"><strong>Absensi Tukang - {{ $project->project_name }}</strong></th></tr>
        <tr><th colspan="8">Tanggal: {{ \Carbon\Carbon::parse($tgl)->translatedFormat('d F Y') }}</th></tr>
        <tr>
            <th>No</th><th>Nama Tukang</th><th>Kategori</th><th>Jam</th><th>Upah/jam</th>
            <th>Lembur (jam)</th><th>Lembur/jam</th><th>Total</th>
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
                <td>{{ $loop->iteration }}</td>
                <td>{{ $a->worker->user->fullname }}</td>
                <td>{{ ucfirst($a->kategori) }}</td>
                <td class="angka">{{ (float) $normal }}</td>
                <td class="angka">{{ $uang($a->upah_jam) }}</td>
                <td class="angka">{{ (float) $a->jam_lembur }}</td>
                <td class="angka">{{ $uang($a->upah_lembur) }}</td>
                <td class="angka">{{ $uang($total) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="7"><strong>Total</strong></td>
            <td class="angka"><strong>{{ $uang($grand) }}</strong></td>
        </tr>
    </tbody>
</table>