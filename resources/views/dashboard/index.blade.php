@extends('tablar::page')

@section('content')

<div class="page-body">
    <div class="container-xl dashboard-container">
        {{-- <div class="pt-2 pb-7 text-center">
            <h2 class="fw-bold">
                Selamat Datang {{ auth()->user()->fullname ?? 'Admin Utama' }} di Sistem Antosa Architect
            </h2>
        </div> --}}
        <div class="row g-4 mt-3">
            @can('lihat data absensi')
            <div class="col-xl-4">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body p-4">

                        <div class="text-center mb-4">
                            <h3 class="mb-1">
                                {{ $greeting }},
                                <strong>{{ auth()->user()->fullname }}</strong>
                            </h3>

                            <div class="text-secondary">
                                {{ now()->translatedFormat('l, d F Y') }}
                            </div>

                            <div class="fs-2 fw-bold mt-2" id="clock"></div>
                        </div>

                        <hr>

                        @if(!$attendanceToday)
                            @include('attendances.partials.check-in')
                        @elseif($attendanceToday->status !== 'present')
                            @include('attendances.partials.non-present')
                        @elseif(is_null($attendanceToday->check_out))
                            @include('attendances.partials.check-out')
                        @elseif(!$attendanceToday->overtime)
                            @include('attendances.partials.after-checkout')
                        @elseif(is_null($attendanceToday->overtime->end_time))
                            @include('attendances.partials.overtime-running')
                        @else
                            @include('attendances.partials.overtime-finished')
                        @endif

                    </div>
                </div>
            </div>
            @endcan
            @can('lihat daftar absensi')
            <div class="col-xl-8">
                <div class="card shadow-sm border-0 rounded-4 h-100">
                    <div class="card-header bg-white d-flex justify-content-between">

                            <div>
                                <h4 class="mb-0">
                                    Daftar Karyawan yang Hadir Hari Ini   
                                </h4>

                                <small class="text-secondary">
                                    {{ now()->translatedFormat('d F Y') }}
                                </small>
                            </div>

                            <span class="badge bg-success">
                                {{ $attendances->count() }} Orang
                            </span>

                        </div>

                        <div class="card-body p-0 attendance-body">

                            <div class="attendance-scroll">

                                <table class="table table-hover align-middle mb-0 {{ $attendances->isEmpty() ? 'attendance-empty' : '' }}">

                                    <thead>

                                    <tr>
                                        <th>Foto</th>
                                        <th>Nama</th>
                                        <th>Jabatan</th>
                                        <th>Jam Masuk</th>
                                        <th>Status</th>
                                    </tr>

                                    </thead>

                                    <tbody>

                                        @forelse($attendances as $attendance)

                                            <tr>

                                                <td width="70">

                                                    <img
                                                        src="{{ $attendance->employee->user->photo_url }}"
                                                        class="avatar-img">

                                                </td>

                                                <td>

                                                    <div class="fw-semibold">
                                                        {{ $attendance->employee->user->fullname ?? '-' }}
                                                    </div>

                                                    <small class="text-secondary">
                                                        {{ $attendance->employee->employee_code }}
                                                    </small>

                                                </td>

                                                <td class="jabatan-column"
                                                    title="{{ $attendance->employee->user->getRoleNames()->join(', ') }}">

                                                    {{ $attendance->employee->user->getRoleNames()->join(', ') }}

                                                </td>

                                                <td>

                                                    {{ \Carbon\Carbon::parse($attendance->check_in)->format('H:i') }}

                                                </td>

                                                <td>

                                                    <span class="badge bg-primary">
                                                        {{ $attendance->attendance_code ?? '-' }}
                                                    </span>

                                                </td>

                                            </tr>

                                        @empty

                                            <tr>

                                                <td colspan="5" class="text-center py-5">

                                                    <div class="text-secondary">

                                                        <div class="fs-4 mb-2">
                                                            📋
                                                        </div>

                                                        <div class="fw-semibold">
                                                            Belum ada karyawan yang hadir hari ini
                                                        </div>

                                                        <small>
                                                            Data absensi akan muncul setelah karyawan melakukan absen.
                                                        </small>

                                                    </div>

                                                </td>

                                            </tr>

                                        @endforelse

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>
                </div>
            </div>
            @endcan

        <div class="row g-4 mt-2">
            @can('lihat data analitik')
                @include('dashboard.partials.traffic-analytics')
            @endcan
            @can('lihat data finance')
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-4 h-100">

                    <div class="card-header">
                        <h5 class="mb-0">💰 Finance</h5>
                    </div>

                    <div class="card-body p-5">
                        <div class="card bg-primary-lt border-0 mb-3">
                            <div class="card-body">
                                <div class="text-secondary">
                                    Total Kas & Bank
                                </div>
                                <div class="fs-1 fw-bold text-primary">
                                    Rp {{ number_format($totalCashBank,0,',','.') }}
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <h4 class="text-center">
                                {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}
                            </h4>
                            <div class="col-md-4">
                                <a href="{{ route('journals.general') }}" class="text-decoration-none text-dark">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="small text-secondary">
                                            📈 Pendapatan
                                        </div>

                                        <div class="fs-4 fw-bold text-success mt-2">
                                            Rp {{ number_format($monthlyRevenue,0,',','.') }}
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-secondary">
                                        📈 Kas Masuk
                                    </div>
                                    <div class="fs-3 fw-bold text-success mt-1">
                                        Rp {{ number_format($cashInThisMonth,0,',','.') }}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-secondary">
                                        📉 Kas Keluar
                                    </div>
                                    <div class="fs-3 fw-bold text-danger mt-1">
                                        Rp {{ number_format($cashOutThisMonth,0,',','.') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="finance-scroll">
                            @foreach($cashAccounts as $account)
                                <div class="finance-card">
                                    <div class="finance-icon">
                                        @if(str_contains(strtolower($account['account_name']), 'bank'))
                                            🏦
                                        @else
                                            💵
                                        @endif
                                    </div>
                                    @php
                                        $words = explode(' ', $account['account_name']);

                                        $line1 = implode(' ', array_slice($words, 0, 2)); // dua kata pertama
                                        $line2 = implode(' ', array_slice($words, 2));    // sisanya
                                    @endphp

                                    <div class="finance-name">
                                        <div>{{ $line1 }}</div>

                                        @if($line2)
                                            <div class="finance-sub">{{ $line2 }}</div>
                                        @endif
                                    </div>
                                    <div class="finance-balance">
                                        Rp {{ number_format($account['balance'],0,',','.') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @endcan
            @can('lihat daftar proyek')
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-4 h-100">

                    <div class="card-header">
                        <h5 class="mb-0">📁 Project</h5>
                    </div>

                    <div class="card-body p-4">
                        <div class="project-scroll mb-4">

                            {{-- Total Project --}}
                            <a href="{{ route('projects.index') }}"
                            class="project-card text-decoration-none text-dark">

                                <div class="project-icon">📁</div>
                                <div class="project-title">Total</div>
                                <div class="project-number">{{ $totalProject }}</div>

                            </a>

                            {{-- Sedang Dikerjakan --}}
                            <div class="project-card">

                                <div class="project-icon">🚧</div>
                                <div class="project-title">Sedang Dikerjakan</div>
                                <div class="project-number text-primary">
                                    {{ $runningBuild }}
                                </div>

                            </div>

                            {{-- Selesai --}}
                            <div class="project-card">

                                <div class="project-icon">✅</div>
                                <div class="project-title">Sudah Selesai</div>
                                <div class="project-number text-success">
                                    {{ $completedBuild }}
                                </div>

                            </div>

                            {{-- Desain --}}
                            <a href="{{ route('projects.index',['type'=>1]) }}"
                            class="project-card text-decoration-none text-dark">

                                <div class="project-icon">🎨</div>
                                <div class="project-title">Desain</div>
                                <div class="project-number text-info">
                                    {{ $totalDesign }}
                                </div>

                            </a>

                            {{-- RAB --}}
                            <a href="{{ route('projects.index',['type'=>2]) }}"
                            class="project-card text-decoration-none text-dark">

                                <div class="project-icon">📑</div>
                                <div class="project-title">RAB</div>
                                <div class="project-number text-warning">
                                    {{ $totalRab }}
                                </div>

                            </a>

                            {{-- Build --}}
                            <a href="{{ route('projects.index',['type'=>3]) }}"
                            class="project-card text-decoration-none text-dark">

                                <div class="project-icon">🏗</div>
                                <div class="project-title">Build</div>
                                <div class="project-number text-success">
                                    {{ $totalBuild }}
                                </div>

                            </a>

                        </div>
                        <hr>
                        <div class="zh-subtitle">Pantau tahap proyek</div>

                        <div class="zh-stage-wrap table-responsive">
                            <table class="table align-middle mb-0" id="stageTable">
                                <thead>
                                    <tr>
                                        <th data-sort="name" data-sort-type="text">Proyek</th>
                                        <th data-sort="stage" data-sort-type="num">Tahap</th>
                                        <th data-sort="since" data-sort-type="num">Di tahap ini sejak</th>
                                        <th data-sort="days" data-sort-type="num">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($projectStages as $p)
                                        @php $days = $p->days_idle; @endphp
                                        <tr data-name="{{ strtolower($p->name) }}"
                                            data-stage="{{ $p->stage_no }}"
                                            data-since="{{ $p->since?->timestamp ?? 0 }}"
                                            data-days="{{ $p->days_idle ?? -1 }}">
                                            <td>
                                                <a href="{{ route('projects.continue', $p->id) }}"
                                                class="fw-semibold text-decoration-none text-reset">
                                                    {{ $p->name }}
                                                </a>
                                                <div>
                                                    <span class="badge bg-secondary-lt">{{ $p->type }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-blue-lt">{{ $p->stage }}</span>
                                                <small class="text-secondary ms-1">{{ $p->stage_no }}/{{ $p->stage_total }}</small>
                                            </td>
                                            <td class="text-secondary">
                                                {{ $p->since?->translatedFormat('d M Y') ?? '-' }}
                                            </td>
                                            <td class="text-end">
                                                @if(is_null($days))
                                                    <span class="badge bg-secondary-lt">Belum ada tanggal</span>
                                                @elseif($days >= 3)
                                                    <span class="badge bg-danger">⚠ Segera Follow Up</span>
                                                    <div class="small text-danger mt-1">{{ $days }} hari belum berpindah tahap</div>
                                                @elseif($days >= 2)
                                                    <span class="badge bg-warning">⚠ Segera Follow Up</span>
                                                    <div class="small text-warning mt-1">{{ $days }} hari belum berpindah tahap</div>
                                                @else
                                                    <span class="badge bg-success-lt">Terbaru</span>
                                                    <div class="small text-secondary mt-1">
                                                        Baru pindah tahap {{ $days == 0 ? 'hari ini' : 'kemarin' }}
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary py-4">
                                                Tidak ada proyek yang sedang berjalan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <hr>
                        <h6 class="mb-3">
                            🏗 Progress Proyek Build
                        </h6>
                        <div style="max-height: 420px; overflow-y: auto;" class="pe-2">
                        @foreach($topBuildProjects as $project)

                            <div class="mb-3">

                                <div class="d-flex justify-content-between">

                                    <a href="{{ route('projects.continue', $project->id) }}"
                                    class="text-decoration-none text-reset">
                                        {{ $project->project_name }}
                                    </a>

                                    <span>
                                        {{ number_format($project->progress,0) }}%
                                    </span>

                                </div>

                                <div class="progress mt-1" style="height:8px;">
                                    <div
                                        class="progress-bar"
                                        style="width: {{ $project->progress }}%">
                                    </div>
                                </div>

                            </div>

                        @endforeach
                        </div>
                    </div>

                </div>
            </div>
            @endcan
        </div>
        @can('lihat data absensi')
        <x-camera-modal
            modal-id="checkInModal"
            title="Absensi Masuk"
            :action="route('attendances.check-in')"
            prefix="checkIn"
            lat-name="check_in_lat"
            lng-name="check_in_lng"
            confirm-text="✅ Konfirmasi Hadir"
        />

        <x-camera-modal
            modal-id="checkOutModal"
            title="Absensi Pulang"
            :action="route('attendances.check-out')"
            prefix="checkOut"
            lat-name="check_out_lat"
            lng-name="check_out_lng"
            confirm-text="✅ Konfirmasi Pulang"
        />

        <x-camera-modal
            modal-id="startOvertimeModal"
            title="Mulai Lembur"
            :action="route('attendance-overtimes.start')"
            prefix="startOvertime"
            lat-name="start_lat"
            lng-name="start_lng"
            confirm-text="✅ Mulai Lembur"
        />

        <x-camera-modal
            modal-id="finishOvertimeModal"
            title="Selesai Lembur"
            :action="route('attendance-overtimes.finish')"
            prefix="finishOvertime"
            lat-name="end_lat"
            lng-name="end_lng"
            confirm-text="✅ Selesai Lembur"
        />
        <x-permission-modal
            modal-id="izinModal"
            title="Ajukan Izin"
            prefix="Izin"
            :confirm-text="match(optional($todayRequest)->status) {
                'pending'  => '⏳ Menunggu Persetujuan',
                'approved' => '✅ Izin Disetujui',
                'rejected' => '🔄 Ajukan Ulang',
                default    => '📨 Kirim Pengajuan',
            }"
        />
        @endcan
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.querySelector('.alert-wrapper');
    if (!wrapper) return;

    const alerts = document.querySelectorAll('.alert-item');
    const total = alerts.length;
    let currentIndex = 0;

    function updateSlide() {
        const offset = -currentIndex * 100;
        wrapper.style.transform = `translateX(${offset}%)`;
    }

    function nextSlide() {
        currentIndex = (currentIndex + 1) % total;
        updateSlide();
    }

    const nextBtn = document.getElementById('nextAlert');
    if (nextBtn) {
        nextBtn.addEventListener('click', nextSlide);
    }

    updateSlide();
});
</script>
<script>

function updateClock() {

    const now = new Date();

    document.getElementById('clock').innerHTML =
        now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }) + ' WIB';
}

updateClock();
setInterval(updateClock, 1000);

let stream;

function initCamera(config) {

    const modal = document.getElementById(config.modal);
    if (!modal) return;

    const camera = document.getElementById(config.camera);
    const canvas = document.getElementById(config.canvas);
    const preview = document.getElementById(config.preview);

    const capture = document.getElementById(config.capture);
    const retake = document.getElementById(config.retake);
    const confirm = document.getElementById(config.confirm);

    const photo = document.getElementById(config.photo);

    const lat = document.getElementById(config.lat);
    const lng = document.getElementById(config.lng);

    modal.addEventListener('shown.bs.modal', async () => {

        if (!navigator.mediaDevices?.getUserMedia) {
            alert("Browser tidak mendukung Camera API.");
            return;
        }

        stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: "user"
            }
        });

        camera.srcObject = stream;

        if (navigator.geolocation) {

            navigator.geolocation.getCurrentPosition(

                (position) => {

                    lat.value = position.coords.latitude;
                    lng.value = position.coords.longitude;

                },

                () => {

                    alert("Tidak bisa mendapatkan lokasi.");

                },

                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }

            );

        }

    });

    modal.addEventListener('hidden.bs.modal', () => {

        if (stream) {

            stream.getTracks().forEach(track => track.stop());

        }

        camera.classList.remove('d-none');
        preview.classList.add('d-none');

        capture.classList.remove('d-none');
        retake.classList.add('d-none');
        confirm.classList.add('d-none');

        photo.value = '';

    });

    capture.addEventListener('click', () => {

        canvas.width = camera.videoWidth;
        canvas.height = camera.videoHeight;

        canvas.getContext('2d').drawImage(camera, 0, 0);

        const image = canvas.toDataURL('image/jpeg');

        photo.value = image;

        preview.src = image;

        preview.classList.remove('d-none');
        camera.classList.add('d-none');

        capture.classList.add('d-none');
        retake.classList.remove('d-none');
        confirm.classList.remove('d-none');

    });

    retake.addEventListener('click', () => {

        photo.value = '';

        preview.classList.add('d-none');
        camera.classList.remove('d-none');

        capture.classList.remove('d-none');
        retake.classList.add('d-none');
        confirm.classList.add('d-none');

    });

}
initCamera({

    modal: 'checkInModal',

    camera: 'checkInCamera',
    canvas: 'checkInCanvas',
    preview: 'checkInPreview',

    capture: 'checkInCapture',
    retake: 'checkInRetake',
    confirm: 'checkInConfirm',

    photo: 'checkInPhoto',

    lat: 'checkInLat',
    lng: 'checkInLng'

});
initCamera({

    modal: 'checkOutModal',

    camera: 'checkOutCamera',
    canvas: 'checkOutCanvas',
    preview: 'checkOutPreview',

    capture: 'checkOutCapture',
    retake: 'checkOutRetake',
    confirm: 'checkOutConfirm',

    photo: 'checkOutPhoto',

    lat: 'checkOutLat',
    lng: 'checkOutLng'

});
initCamera({

    modal: 'startOvertimeModal',

    camera: 'startOvertimeCamera',
    canvas: 'startOvertimeCanvas',
    preview: 'startOvertimePreview',

    capture: 'startOvertimeCapture',
    retake: 'startOvertimeRetake',
    confirm: 'startOvertimeConfirm',

    photo: 'startOvertimePhoto',

    lat: 'startOvertimeLat',
    lng: 'startOvertimeLng'

});
initCamera({

    modal: 'finishOvertimeModal',

    camera: 'finishOvertimeCamera',
    canvas: 'finishOvertimeCanvas',
    preview: 'finishOvertimePreview',

    capture: 'finishOvertimeCapture',
    retake: 'finishOvertimeRetake',
    confirm: 'finishOvertimeConfirm',

    photo: 'finishOvertimePhoto',

    lat: 'finishOvertimeLat',
    lng: 'finishOvertimeLng'

});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('stageTable');
    if (!table) return;

    const tbody = table.querySelector('tbody');
    const state = {};

    table.querySelectorAll('th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        th.title = 'Klik untuk mengurutkan';

        th.addEventListener('click', () => {
            const key = th.dataset.sort;
            const isNum = th.dataset.sortType === 'num';
            const asc = state[key] = !state[key];

            const rows = [...tbody.querySelectorAll('tr[data-name]')];
            rows.sort((a, b) => {
                const x = a.dataset[key], y = b.dataset[key];
                const cmp = isNum ? x - y : x.localeCompare(y, 'id');
                return asc ? cmp : -cmp;
            });
            rows.forEach(r => tbody.appendChild(r));

            table.querySelectorAll('th[data-sort]').forEach(h =>
                h.textContent = h.textContent.replace(/ [▲▼]$/, ''));
            th.textContent += asc ? ' ▲' : ' ▼';
        });
    });
});
</script>
@endpush
<style>
.footer.footer-transparent {
    display: flex;
    margin-left: 0;
    flex-direction: column;
    padding: 20px 20px 20px 16px;
    transition: all .3s ease;
}

.sidebar-collapsed .footer.footer-transparent {
    padding-left: 20px;
    padding-right: 18px;
    margin-left: 0 !important;
    margin-right: 0 !important;
}
.zh-stage-wrap a:hover { text-decoration: underline !important; }
.progress-link:hover { text-decoration: underline !important; }
</style>