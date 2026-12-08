<div style="position:absolute; left:0; top:0; width:210mm; height:297mm;">
    <img src="{{ $coverPath }}" style="width:210mm; height:297mm;">
</div>

{{-- tulisan "Minggu Ke - N" di bawah judul --}}
<div style="position:absolute; left:14mm; top:60mm; width:48mm;
            font-family:sans-serif; font-size:16pt; font-weight:bold;
            color:#1a1a1a; background-color:#ffffff; padding:1.5mm 3mm;">
    Minggu Ke - {{ $weekNo ?? '-' }}
</div>