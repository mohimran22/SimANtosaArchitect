<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Draft Kontrakk {{ $project->project_name }}</title>

<style>
    @page {
        margin: 140px 30px 110px 30px;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
        line-height: 1.5;
        margin: 0;
        padding: 0;
    }

    .header {
        position: fixed;
        top: -110px;
        left: 0;
        right: 0;
        width: 100%;
    }

    .footer {
        position: fixed;
        bottom: -70px;
        left: 0;
        right: 0;
        width: 100%;
    }

    .content {
        width: 100%;
        text-align: justify;
    }

    /* Semua paragraf isi kontrak */
    .content p {
        text-align: justify;
        margin-top: 0;
        margin-bottom: 12px;
        margin-left: 1cm;
        margin-right: 1cm;
    }
    .title {
        text-align: center;
        font-weight: bold;
        text-transform: uppercase;
        margin-bottom: 20px;
    }
    .kop {
        text-align: center;
        font-weight: bold;
        font-size: 18px;
        margin-bottom: 5px;
    }
    .subkop {
        text-align: center;
        font-size: 14px;
        margin-bottom: 25px;
        line-height: 1.6;
    }
    .subkop .lokasi {
        margin-bottom: 5px;
    }

    .subkop .antara,
    .subkop .dan {
        margin: 5px 0;
    }

    .subkop .pihak {
        margin: 5px 0;
        font-weight: bold;
    }
    .garis {
        display: block;
        border-bottom: 1px solid #000;
        padding-bottom: 6px;
        width: 100%;
    }

    .pasal-block {
        page-break-inside: avoid;
    }
    .rekening-block {
        page-break-inside: avoid;
    }

    table.no-border tr {
        page-break-inside: avoid;
    }
    .section-title {
        font-weight: bold;
        margin-top: 25px;
        margin-bottom: 10px;
        text-align: center;
        text-transform: uppercase;
    }
    table.ttd {
        width: 100%;
        margin-top: 40px;
        text-align: center;
    }
    .no-border td {
        border: none !important;
        padding: 4px 0;
    }
    table.pekerjaan-list,
    table.pekerjaan-list tr,
    table.pekerjaan-list td {
        border: none;
        border-collapse: collapse;
        padding: 0;
        margin: 0;
        background: none;
    }

    table.pekerjaan-list {
        width: 100%;
    }

    table.pekerjaan-list td {
        vertical-align: top;
        padding-bottom: 3px;
    }

</style>
</head>
<body>

<div class="header">
    <img src="{{ public_path('images/header-penawaran.jpg') }}" style="width:100%;">
</div>

<!-- ================= FOOTER ================= -->
<div class="footer">
    <img src="{{ public_path('images/footer-penawaran.jpg') }}" style="width:100%;">
</div>
<div class="kop">
    <u>KONTRAK</u><br>
    PELAKSANAAN PEKERJAAN {{ strtoupper($offer->project->project_name ?? '-') }}
</div>

<div class="subkop">
    <div class="lokasi">
        {{ strtoupper($offer->project->project_location ?? '-') }},
        {{ strtoupper($offer->project->city->name ?? '-') }},
        {{ strtoupper($offer->project->province->name ?? '-') }}
    </div>
    <div class="antara">
            antara
    </div>
    <div class="pihak">
            {{ strtoupper($offer->project->customer->display_name_with_title) }}

    </div>
    <div class="dan">
            dengan
    </div>
    <div class="pihak garis">
            Ir. Ar. DWIANTOSA AHMAD FATHONY, IAI., IPP
    </div>
</div>

<table class="no-border" style="margin-left:1cm" width="100%">
    <tr>
        <!-- KIRI -->
        <td width="60%">
            <table class="no-border">
                <tr>
                    <td width="30%">Nomor</td>
                    <td>: {{ $offer->contract_number ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Tanggal</td>
                    <td>: {{ \Carbon\Carbon::parse($offer->contract_date ?? now())->translatedFormat('d F Y') }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<div class="content">
<p>
    Pada hari ini, {{ $hari }}, tanggal {{ $tanggal_terbilang }},
    bulan {{ $bulan }}, tahun {{ $tahun_terbilang }},
    kami yang bertanda tangan di bawah ini:
</p>
</div>

<table style="margin-left:1cm">
<tr><td width="120">Nama</td><td>: {{ strtoupper($offer->project->customer->user->fullname) }}</td></tr>
<tr><td>NIK</td><td>: {{ $project->customer->user->identity_number ?? '..................' }}</td></tr>
<tr><td>Alamat</td><td>: {{ $project->customer->user->address }}</td></tr>
<tr><td>Telepon</td><td>: {{ $project->customer->user->phone }}</td></tr>
</table>
<div class="content">
<p >
Dalam hal ini bertindak sebagai Pemilik Rumah dan Pemberi Tugas, 
selanjutnya disebut sebagai <strong>Pihak Pertama</strong>.
</p>
</div>

<table style="margin-left:1cm">
<tr><td width="120">Nama</td><td>: Ir. Ar. DWIANTOSA AHMAD FATHONY, IAI., IPP.</td></tr>
<tr><td>NIK</td><td>: 3509190306920005</td></tr>
<tr><td>Alamat</td><td>: JL. Kertajaya II / 155, Jember Kidul, Jember</td></tr>
<tr><td>Telepon</td><td>: 0852 3687 3007</td></tr>
</table>
<div class="content">
<p >
Dalam hal ini bertindak sebagai Pelaksana Pekerjaan {{ ($offer->project->project_name ?? '-') }} milik {{ $offer->project->customer->display_name_with_title }} di {{ strtoupper($offer->project->city?->name ?? '-') }}
 dan selanjutnya disebut sebagai <strong>Pihak Kedua</strong>.
</p>

<p >
Kedua belah pihak telah sepakat untuk mengadakan ikatan Kontrak PELAKSANAAN PEKERJAAN
<strong>{{ strtoupper($offer->project->project_name ?? '-') }}</strong> yang terletak di
{{ $offer->project->project_location ?? '.............' }}
Kel. {{ $offer->project->subDistrict->name }}, Kec. {{ $offer->project->district->name }}, {{ $offer->project->city->name }}, {{ $offer->project->province->name }}.
</p>


<p>
<strong>Pihak Pertama</strong> bersedia membayar seluruh biaya pelaksanaan pekerjaan, 
sedangkan <strong>Pihak Kedua</strong> bersedia untuk melaksanakan pekerjaan {{ strtoupper($offer->project->project_name ?? '-') }} 
tersebut sesuai dengan  gambar dan perencanaan teknik yang telah disepakati kedua belah pihak. 
Dengan ketentuan yang disebutkan dalam pasal-pasal sebagai berikut :
</p>
</div>
<!-- PASAL 1 -->
<p class="section-title text-center">
    Pasal 1<br>
    Tujuan Kontrak
</p>
<div class="content">
<p >
Tujuan kontrak ini adalah sebagai ikatan kesepakatan kedua belah pihak yang tertuang dalam dokumen kontrak,
sebagai dasar dalam Pelaksanaan Pekerjaan {{ strtoupper($offer->project->project_name) }} 
yang terletak di
<strong>{{ $offer->project->project_location }}</strong>
Kel. {{ $offer->project->subDistrict->name }}, Kec. {{ $offer->project->district->name }}, {{ $offer->project->city->name }}, {{ $offer->project->province->name }}.
</p>
</div>

{{-- PASAL 2 --}}
<p class="section-title text-center">
    Pasal 2<br>
    Bentuk Pekerjaan
</p>
<div class="content">
<p >
Bentuk pekerjaan yang akan dilaksanakan oleh <strong>Pihak Kedua</strong>
adalah sebagai berikut:
</p>

<ol>
    <li >
        Pekerjaan Perencanaan dan Pelaksanaan {{ strtoupper($offer->project->project_name) }}.
    </li>

    <li >
        Perencanaan berupa desain, gambar, spesifikasi dan RAB yang dilaksanakan sesuai dengan
        permintaan Pihak Pertama.
    </li>
    <li >
        Perencanaan berupa desain, gambar, spesifikasi dan RAB yang dilaksanakan sesuai dengan
        permintaan Pihak Pertama.
    </li>
    <li >
        Pelaksanaan Pembangunan {{ $offer->project->project_name }} harus sesuai dengan : desain, gambar, spesifikasi serta
        jangka waktu pelaksanaan yang telah disepakati oleh kedua belah pihak.
    </li>

    {{-- <li >
        Adapun Rincian Anggaran Biaya yang dilaksanakan adalah sebagai berikut:
    </li> --}}
</ol>
</div>
{{-- @php
    $categoryIndex = 0;
@endphp

@foreach($items as $floorName => $floorItems)

    <h3>{{ strtoupper($floorName) }}</h3>

    @php
        $categoryGroups = $floorItems->groupBy('category_name')->values();
    @endphp

    @foreach($categoryGroups as $categoryItems)
        @php
            $categoryName = $categoryItems->first()->category_name ?? 'Tanpa Kategori';
            $categoryName = preg_replace('/^HARGA SATUAN\s*\**\s*/i', '', $categoryName);
            $categoryLetter = number_to_letters($categoryIndex);
            $itemNo = 1;
            $lastDescription = null;
        @endphp

        <table class="pekerjaan-list">
            <tr>
                <td style="width:45px;"><strong>{{ $categoryLetter }}.</strong></td>
                <td><strong>{{ strtoupper($categoryName) }}</strong></td>
            </tr>

            @foreach($categoryItems as $item)
                @php
                    $description = trim((string) $item->description);
                    $showNumber = $description === '' || $description !== $lastDescription;
                    $currentNo = $itemNo;
                    if ($showNumber) { $itemNo++; }
                    $lastDescription = $description;
                @endphp
                <tr>
                    <td style="width:45px;">
                        @if($showNumber)
                            {{ $currentNo }}.
                        @endif
                    </td>
                    <td>
                        @if($description !== '')
                            @if($showNumber)
                                {{ $description }}<br>
                            @endif
                            <span style="padding-left:12px; display:inline-block;">- {{ $item->item_name }}</span>
                        @else
                            {{ $item->item_name }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        @php $categoryIndex++; @endphp
    @endforeach

@endforeach --}}

<!-- PASAL 3 -->
<p class="section-title text-center">
    Pasal 3<br>
    Sistem Pekerjaan
</p>
<div class="content">
<p >
<p>Sistem pekerjaan yang disepakati oleh kedua belah pihak adalah sebagai berikut :</p>

<ol>
    <li><strong>Pihak Pertama</strong> menggunakan sistem penunjukan langsung dengan menyediakan anggaran biaya yang diperlukan.</li>
    <li><strong>Pihak Pertama</strong> menyetujui hasil Rincian Anggaran Biaya (RAB) yang telah dibuat oleh <strong>Pihak Kedua</strong>.</li>
    <li><strong>Pihak Kedua</strong> dalam melaksanakan Pekerjaan {{ strtoupper($offer->project->project_name ?? '-') }} wajib memenuhi
            ketentuan berupa desain gambar dan spesifikasi yang telah ditentukan, serta menyesuaikan
            dengan kondisi dan situasi dilokasi.</li>
    <li>Apabila terjadi kecelakaan kerja atau sakit pada para pekerja didalam lingkup Pekerjaan {{ strtoupper($offer->project->project_name ?? '-') }}, 
        biaya yang ditimbulkan sepenuhnya menjadi tanggung jawab <strong>Pihak Kedua</strong>.</li>
</ol>
</p>
</div>
<!-- PASAL 4 – BIAYA -->
<p class="section-title text-center">
    Pasal 4<br>
    Biaya
</p>
<div class="content">
<p >
Biaya Pelaksanaan Pekerjaan {{ strtoupper($offer->project->project_name) }}  
{{ strtoupper($offer->project->customer->display_name_with_title) }} yang telah disepakati kedua belah pihak adalah senilai
<b>Rp {{ number_format($offer->grand_total, 0, ',', '.') }}</b>
({{ terbilang($offer->grand_total) }} rupiah).
<p>
Anggaran Biaya tesebut di atas akan digunakan untuk membiayai Pelaksanaan Pekerjaan 
{{ strtoupper($offer->project->project_name) }} 
sesuai desain gambar dan spesifikasi yang telah ditetapkan.
</p>
</p>
<p><strong>RAB tidak termasuk : </strong></p>

<ol>
    <li>Pajak – pajak yang di timbulkan atas pelaksanaan {{ strtoupper($offer->project->project_name) }} termasuk pajak pelaksanaan, pajak pribadi, pajak membangun sendiri dan lain-lain.</li>
    <li>Persetujuan Bangunan Gedung  ( PBG ) mulai dari, lurah / kepala desa, camat dan pihak ciptakarya {{ $offer->project->city->name }}.</li>
</ol>
</div>
<!-- PASAL 5 – PEMBAYARAN -->
<p class="section-title text-center">
    Pasal 5<br>
    Sistem Pembayaran
</p>
<div class="content">
<p>
Pembayaran atas pekerjaan pembangunan dilakukan dengan sistem bertahap yaitu:
</p>

@foreach($termins as $termin)

<p class="indent">
    Tahap {{ $termin->termin_no }} :
    Pembayaran
    {{ number_format((float) $termin->percentage, 2, ',', '.') }}%
    x
    <strong>
        Rp {{ number_format((float) $offer->grand_total, 0, ',', '.') }}
    </strong>
    =
    <strong>
        Rp {{ number_format((float) $termin->amount, 0, ',', '.') }}
    </strong>
    (
    {{ ucwords(terbilang((float) $termin->amount)) }}
    Rupiah
    )

    @if($termin->description)
        {{ $termin->description }}
    @endif
</p>

@endforeach

<p class="indent">
Pelunasan dibayarkan pada saat Berita Acara Serah Terima Pekerjaan ditandatangani
kedua belah pihak dan <strong>Pihak Pertama</strong> menyatakan bisa menerima dengan baik
Pekerjaan {{ strtoupper($offer->project->project_name) }} tersebut.
</p>

<div class="rekening-block">
    <p style="margin-bottom:4px;">
        <strong>Pembayaran dilakukan melalui transfer ke rekening: </strong>
    </p>

    <table class="no-border" style="margin-left:1cm;">
        <tr>
            <td width="120">Penerima</td>
            <td>: <strong>DWIANTOSA AHMAD FATHONY</strong></td>
        </tr>
        <tr>
            <td>Bank</td>
            <td>: BANK BCA</td>
        </tr>
        <tr>
            <td>No. Rekening</td>
            <td>: 0241575429</td>
        </tr>
    </table>
</div>
</div>
<div class="pasal-block">
<p class="section-title text-center">
    Pasal 6<br>
    Jangka Waktu Pelaksanaan
</p>
<div class="content">
    <p>
    Jangka waktu pelaksanaan pekerjaan {{ strtoupper($offer->project->project_name) }}
    estimasi maksimal adalah <strong>{{ $job_duration }}</strong> hari kerja
    ( {{ ucwords($job_duration_text) }} hari ),
    terhitung sejak disepakati awal mulai pekerjaan yaitu pada tanggal
    {{ \Carbon\Carbon::parse($project->start_date ?? now())->translatedFormat('d F Y') }}
    dan estimasi selesai pada
    {{ \Carbon\Carbon::parse($project->end_date ?? now())->translatedFormat('d F Y') }}.
    </p>
    @php
        $contractValue = $offer->grand_total ?? 0;

        $dailyPenalty = $contractValue * 0.0005; // 0,05%
        $maxPenalty = $contractValue * 0.002;    // 0,2%
    @endphp

    <p>
        Apabila terjadi keterlambatan pengerjaan dari waktu yang telah ditentukan, maka
        <strong>Pihak Kedua</strong> wajib membayar denda kepada
        <strong>Pihak Pertama</strong> sebesar 0,05% dari nilai kontrak untuk setiap hari
        keterlambatan atau sebesar
        Rp {{ number_format($dailyPenalty, 0, ',', '.') }}
        ({{ terbilang($dailyPenalty) }} rupiah) per hari.
        Maksimum 0,2% atau sebesar
        Rp {{ number_format($maxPenalty, 0, ',', '.') }}
        ({{ terbilang($maxPenalty) }} rupiah).
    </p>

    <p>
    Sedangkan apabila terjadi keterlambatan pembayaran <strong>Pihak Pertama</strong> terhadap termin atau tahapan pembayaran yang diajukan oleh <strong>Pihak Kedua</strong>, 
    maka <strong>Pihak Pertama</strong> wajib membayar denda pada <strong>Pihak Kedua</strong> sebesar 0.05% dari besarnya jumlah termin yang diajukan untuk setiap hari keterlambatan, 
    terhitung 3 ( Tiga ) hari sejak tanggal tanda terima pengajuan berkas termin. Maksimum 0,2% dari jumlah termin yang diajukan.
    </p>
</div>
</div>
    <p class="section-title text-center">
        Pasal 7<br>
        Perubahan
    </p>
    <div class="content">
        <p>
            Apabila pada waktu pengerjaan pelaksanaan konstruksi terdapat perubahan-perubahan terhadap
            luasan, posisi dan bentuk serta penambahan pekerjaan dan atau material bangunan diluar dari perjanjian yang telah
            disepakati oleh kedua belah pihak, maka <strong>Pihak Pertama</strong> wajib membayar setiap perubahan biaya 
            pembongkaran dan pemasangan kembali yang besarnya disesuaikan dengan kondisi dan situasi yang
            ada, serta akan berpengaruh terhadap jangka waktu pelaksanaan yang oleh karenanya akan dilakukan
            penyesuaian ulang sesuai bobot pekerjaan tambahannya.
        </p>
        <p>
            Sebaliknya apabila terjadi perubahan pengurangan volume bangunan atau pengurangan material
            maka, dapat dilakukan addendum kontrak atau dikompensasi pekerjaan lain yang disepakati oleh
            kedua belah pihak.
        </p>
    </div>

<div class="pasal-block">
<p class="section-title text-center">
    Pasal 8<br>
    Masa Pemeliharaan
</p>
<div class="content">
<p >
    <ol>
        <li>Masa pemeliharaan berlaku selama {{ $project->masa_pemeliharaan }} ({{ terbilang($project->masa_pemeliharaan)}}) hari, setelah selesai pekerjaan/serah
            terima hasil pekerjaan yang diikuti dengan penandatanganan berita acara penyerahan bangunan.</li>
        <li>Apabila dalam masa pemeliharaan tersebut terdapat kerusakan yang disebabkan bukan dari
            pekerjaan <strong>Pihak Kedua</strong>, maka <strong>Pihak Pertama</strong> tidak berhak menuntut <strong>Pihak Kedua</strong> untuk
            mengerjakannya.</li>
    </ol>
</p>
<p class="indent">
Namun, <strong>Pihak Kedua</strong> dapat memperbaiki kerusakan tersebut sesuai dengan formulir perubahan
dengan biaya yang ditanggung oleh <strong>Pihak Pertama</strong> sebesar Rp. 50.000/m2 ( tidak termasuk
biaya material yang diganti/rusak).
</p>
</div>
</div>
<p class="section-title text-center">
    Pasal 9<br>
    Lain - Lain
</p>
<div class="content">
<p>
<strong>Pihak Pertama</strong> dan <strong>Pihak Kedua</strong> akan bersama- sama mematuhi dengan baik dan bertanggung jawab terhadap seluruh kesepakatan kerja yang telah disepakati.
</p>
<p>
Namun apabila terjadi Force Majeure atau bencana alam yang diluar kemampuan Para Pihak, maka hal tersebut bukan menjadi tanggungan Para Pihak.
</p>
<p>
    Demikian Kontrak Kerja ini telah di sepakati dan di tanda tangani diatas materai yang cukup, untuk dilaksanakan dengan penuh rasa tanggung jawab tanpa adanya campur tangan dari pihak lain. 
</p>
</div>
<table width="100%" style="margin-top:20px;">
<tr>

    <td width="50%" style="text-align:center; vertical-align:top;">Pemilik Rumah
        {{-- <strong>Pemilik Rumah</strong> --}}

        <div style="height:140px;">
            <!-- ruang tanda tangan -->
        </div>

        <u>{{ strtoupper($offer->project->customer->display_name_with_title) }}</u>
    </td>

    <td width="50%" style="text-align:center; vertical-align:top;">PT. Tosa Ahmad Jaya<br>
        <strong>Antosa Architect</strong>
        <div style="height:120px;">
                {{-- <img src="{{ public_path('images/ttd-dwiantosa.png') }}"
                     style="height:140px;"> --}}
        </div>
        {{-- <div style="height:120px;">
            @if($offer->approved_at)
                <img src="{{ public_path('images/ttd-dwiantosa.png') }}"
                     style="height:140px;">
            @endif
        </div> --}}

        <u>Ir. Ar. Dwiantosa Ahmad F., IAI., IPP</u>
    </td>

</tr>
</table>

</body>
</html>