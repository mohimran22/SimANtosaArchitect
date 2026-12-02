<div style="position:absolute; left:0; top:0; width:210mm; height:297mm;">
    <img src="{{ $coverPath }}" style="width:210mm; height:297mm;">
</div>

{{-- kotak minggu, pojok kiri bawah --}}
<div style="position:absolute; right:12mm; top:263mm; width:22mm; height:22mm;
            background-color:#ffffff; border:0.6mm solid #000000;
            text-align:center;">
    <div style="font-size:26pt; font-weight:bold; line-height:22mm;">{{ $weekNo ?? '-' }}</div>
</div>