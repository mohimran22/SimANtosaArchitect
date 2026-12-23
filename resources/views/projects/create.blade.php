@extends('tablar::page')

@section('content')

<div class="page-header d-print-none mb-4">
    <div class="container-xl">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a href="{{ route('projects.index') }}" class="btn btn-dark d-flex align-items-center">
                    <i class="ti ti-arrow-left"></i>
                </a>
                <h2 class="mb-0 text-truncate">Tambah Proyek</h2>
            </div>

            @if($project?->project_type == 3 && !($isContractor ?? false))
                @can('ubah data proyek')
                    <button type="button" class="btn btn-dark flex-shrink-0 btn-atur-target"
                            data-bs-toggle="modal" data-bs-target="#modalAturTarget">
                        <i class="ti ti-target me-sm-1"></i>
                        <span class="d-none d-sm-inline">Atur Target</span>
                    </button>
                @endcan
            @endif
        </div>
    </div>
</div>

    <div class="page-body">
        <div class="container-xl">
            @if($project?->project_type == 3 && !$isContractor && $project->target)
                @can('ubah data proyek')
                    @include('projects.components.target-keuangan')
                @endcan
            @endif
            @include('projects.components.timeline-horizontal')
                @php
                use Illuminate\Support\Facades\Storage;
                    $rab = $project?->rab;
                    $planning = $project?->planning;
                    $disableEdit = $surveyWaiting;
                    
                        $final = $project?->project_type == 1 
                            ? $project?->finalDocument 
                            : $project?->finalBuild;
                    
                    $isContractor = $isContractor ?? false;
                    $ReadOnly = !$canEdit || $isContractor;
                        $offerTitle =
                            $project?->project_type == 1
                                ? '4. Penawaran Jasa Desain'
                                : ($project?->project_type == 2
                                    ? '4. Penawaran Jasa RAB'
                                    : '4. Penawaran Jasa Build');

                        $contractTitle = $project?->project_type == 1
                                ? '5. Kontrak Pelaksanaan Pekerjaan'
                                : '6. Kontrak Pelaksanaan Pekerjaan';
                            $invoiceTitle =
                                $project?->project_type == 1
                                    ? '6. Invoice Pembayaran Desain (DP)'
                                    : ($project?->project_type == 2
                                        ? '5. Invoice Jasa Pembuatan RAB'
                                        : '7. Invoice Termin');
                            $workTitle =
                                $project?->project_type == 1
                                    ? '7. Form Pengerjaan'
                                    : ($project?->project_type == 2
                                        ? '6. Form Pembuatan RAB'
                                        : '8. Form Kemajuan Pekerjaan');
                            $finalTitle =
                                $project?->project_type == 1
                                    ? '9. Hasil Proyek'
                                    : '9. Serah Terima';
                            $invoiceFinalTitle =
                                $project?->project_type == 1
                                    ? '8. Invoice Pelunasan Desain'
                                    : '6. Rencana Anggaran Biaya';
                            $invoiceFinal = $project?->invoices
                                ->where('invoice_type', 'final')
                                ->first();
                            $level8 = $project?->levels->firstWhere('level_order', 8);
                            $level9 = $project?->levels->firstWhere('level_order', 9);

                @endphp
            @if($activeStep == 1 && !$isContractor)
            <div id="project" class="step-section">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body px-5 py-4">
                        <h3 class="mb-4 fw-bold">Buat Proyek Baru</h3>
                        @include('projects.steps.create-project')
                    </div>
                </div>
            </div>
            @endif
            @if($activeStep >= 2)
                    <x-collapse-card title="Proyek" target="project-body">
                        <x-slot:actions>
                            @if(!$isContractor && auth()->user()->can('ubah data proyek'))
                            <div class="btn-group">
                                <button type="button" id="btn-edit-project"
                                    class="btn btn-sm btn-dark me-2"
                                    title="Edit Data">
                                    <i class="ti ti-edit"></i>
                                </button>
                            </div>
                            @endif
                        </x-slot:actions>
                        <div id="project-view">
                            @include('projects.details.project')
                        </div>
                        @if(!$isContractor)
                        <div id="project-edit" style="display:none;">
                            @include('projects.edit.project-form')    
                        </div>
                        @endif
                    </x-collapse-card>

                @if($activeStep == 2 && !$isContractor)
                <div id="form-konsultasi" class="step-section">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body px-5 py-4">
                            <h3 class="mb-4 fw-bold">1. Form Konsultasi</h3>
                            @include('projects.steps.consultation-form')
                        </div>
                    </div>
                </div>  
                @endif
            @endif
            @unless($isContractor)
            @if($activeStep >= 3)   
            <div id="detail-konsultasi" class="step-section">      
                <x-collapse-card title="1. Tahap Konsultasi" target="consultation-body">
                        <x-slot:actions>
                            @can('ubah data proyek')
                            <div class="btn-group">
                                <button type="button" id="btn-edit-consultation" 
                                    class="btn btn-sm btn-dark me-2"
                                    title="Edit Data">
                                    <i class="ti ti-edit"></i>
                                </button>
                            </div>
                            @endcan
                        </x-slot:actions>
                        <div id="consultation-view">
                            @include('projects.details.consultation')
                        </div>
                        <div id="consultation-edit" style="display:none;">
                            @include('projects.edit.consultation-form')    
                        </div>
                </x-collapse-card>
                
            <div id="planning" class="step-section">
                    <x-collapse-card title="2. Tahap Rencana Survei" target="planning-body">
                        <x-slot:actions>
                            @if($project->planning)
                                @can('ubah data proyek')
                                <div class="btn-group">
                                    <button type="button"
                                        id="btn-edit-planning"
                                        class="btn btn-sm btn-dark me-2 {{ $disableEdit ? 'disabled' : '' }}"
                                        {{ $disableEdit ? 'disabled' : '' }}
                                        title="{{ $disableEdit ? 'Menunggu persetujuan biaya survei' : 'Edit Data' }}">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                </div>
                                @endcan
                            @endif
                        </x-slot:actions>

                        @if(!$project->planning)
                            
                            @include('projects.steps.planning-form')
                        @else
                            
                            <div id="planning-view">
                                @include('projects.details.planning')
                            </div>
                            @if(!$surveyWaiting || !$surveyApproved)
                                <div id="planning-edit" style="display:none;">
                                    @include('projects.edit.planning-form')
                                </div>
                            @endif
                        @endif

                        @if($surveyInvoice && $surveyInvoice->status === 'rejected')
                            <div class="alert alert-danger mt-4">
                                Biaya survei ditolak:<br>{{ $surveyInvoice->reject_note }}     
                            </div>
                        @elseif($surveyInvoice && $surveyInvoice->status === 'waiting_approval' && $surveyInvoice->amount > 0)
                            <div class="alert alert-warning mt-4">
                                Menunggu persetujuan biaya survei dari customer (via PDF)<br>
                                Data rencana survei tidak dapat diubah selama proses persetujuan.
                            </div>
                        @endif

                    </x-collapse-card>
            </div>
            @endif
            <div id="survei" class="step-section">
                @if(
                    $activeStep == 4 &&
                    $planning &&
                    (
                        $project->levels->firstWhere('level_order', 3)?->is_started
                    )
                )
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body px-5 py-4">
                            <h3 class="mb-3 fw-bold">3. Form Survei Lapangan</h3>
                            @include('projects.steps.survey-form')
                        </div>
                    </div>
                @endif
                @if($activeStep >= 5)
                    <x-collapse-card  title="3. Tahap Survei" target="survei-body">   
                            <x-slot:actions>
                                @can('ubah data proyek')
                                <div class="btn-group">
                                    <button type="button" id="btn-edit-survey"
                                        class="btn btn-sm btn-dark me-2"
                                        title="Edit Data">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                </div>
                                @endcan
                            </x-slot:actions>
                            <div id="survey-view">
                                @include('projects.details.survey')
                            </div>
                            <div id="survey-edit" style="display:none;">
                                @include('projects.edit.survey-form')
                            </div>
                    </x-collapse-card>
                @endif
            </div>
            <div id="offer" class="step-section">
                @if($activeStep == 5)
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body px-5 py-4">
                            @if($project->project_type == 1)
                                <h3 class="mb-3 fw-bold">4. Form Penawaran Jasa Desain</h3>
                                @include('projects.steps.desain-form')
                            @elseif($project->project_type == 2)
                                <h3 class="mb-3 fw-bold">4. Form Penawaran Pembuatan RAB</h3>
                                @include('projects.steps.rab-form')
                            @elseif($project->project_type == 3)
                                <h3 class="mb-3 fw-bold">4. Penawaran Jasa Build</h3>
                                @include('projects.steps.build-form')
                            @endif
                        </div>
                    </div>
                @endif
                @if($project && $project->offer)
                    <x-collapse-card :title="$offerTitle" target="offer-body">
                            <x-slot:actions>
                                @can('ubah data proyek')
                                <div class="btn-group">
                                    <button type="button"
                                            class="btn btn-sm btn-dark me-2 btn-toggle-offer"
                                            data-view="offer-view"
                                            data-edit="offer-edit"
                                            title="Edit Data">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                </div>
                                @endcan
                            </x-slot:actions>
                            @if($project->offer)
                                <div id="offer-view">
                                    @if($project->project_type == 1)
                                        @include('projects.details.offer')
                                    @elseif($project->project_type == 2)
                                        @include('projects.details.raboffer')
                                    @elseif($project->project_type == 3)
                                        @include('projects.details.buildoffer')
                                    @endif
                                </div>
                                <div id="offer-edit" style="display:none;">
                                    @if($project->project_type == 1)
                                        @include('projects.edit.offer-form')
                                    @elseif($project->project_type == 2)
                                        @include('projects.edit.raboffer-form')
                                    @elseif($project->project_type == 3)
                                        @include('projects.edit.buildoffer-form')
                                    @endif
                                </div>
                            @endif
                    </x-collapse-card>    
                @endif
            </div>
            @if(
                $project?->project_type == 3
                && $activeStep >= 5
                && $project->offer
            )
            <div id="termin-setting" class="step-section">

                @if(!$project->buildTermins->count())

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body px-5 py-4">

                            <h3 class="mb-3 fw-bold">
                                5. Form Setting Termin Build
                            </h3>

                            @include('projects.steps.build-termin-setting')

                        </div>
                    </div>

                @else

                    <x-collapse-card
                        title="5. Setting Termin Build"
                        target="termin-setting-body"
                    >

                        <x-slot:actions>

                            @can('ubah data proyek')

                            <div class="btn-group">

                                <button
                                    type="button"
                                    class="btn btn-sm btn-dark me-2 btn-toggle-termin"
                                    data-view="termin-view"
                                    data-edit="termin-edit"
                                    title="Edit Setting Termin"
                                >
                                    <i class="ti ti-edit"></i>
                                </button>

                            </div>

                            @endcan

                        </x-slot:actions>
                        <div id="termin-view">
                            @include('projects.details.build-termin')
                        </div>
                        <div id="termin-edit" style="display:none;">
                            @include('projects.edit.build-termin-form')
                        </div>

                    </x-collapse-card>

                @endif

            </div>
            @endif
            @if(
                $project?->offer
                &&
                (
                    (
                        $project->project_type == 1
                        && $activeStep >= 6
                    )
                    ||
                    (
                        $project->project_type == 3
                        && $activeStep >= 6
                        && $project->levels
                            ->firstWhere('level_order', 5)
                            ?->is_completed
                    )
                )
            )
            <div id="kontrak" class="step-section">
                <x-collapse-card :title="$contractTitle" target="kontrak-body">
                        @php
                            $contractOffer   = $project->offer;
                            $contractLocked  = (bool) $contractOffer?->approved_at;
                            $contractDateVal = $contractOffer?->contract_date
                                ? \Carbon\Carbon::parse($contractOffer->contract_date)->format('Y-m-d')
                                : now()->format('Y-m-d');
                        @endphp

                        @if($contractOffer?->contract_number)
                            <p class="mb-3 text-muted">
                                Nomor Kontrak: <strong>{{ $contractOffer->contract_number }}</strong>
                            </p>
                        @endif

                        @can('ubah data proyek')
                                <form action="{{ route('projects.contract.date', $project->id) }}"
                                    method="POST"
                                    class="row g-2 align-items-end mb-3">
                                    @csrf
                                    <div class="col-md-4">
                                        <label class="form-label" for="contract_date">Tanggal Kontrak</label>
                                        <input type="date"
                                            id="contract_date"
                                            name="contract_date"
                                            class="form-control @error('contract_date') is-invalid @enderror"
                                            value="{{ old('contract_date', $contractDateVal) }}"
                                            required>
                                        @error('contract_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-dark">
                                            <i class="ti ti-device-floppy"></i> Simpan Tanggal
                                        </button>
                                    </div>
                                    <div class="col-12">
                                        <small class="text-muted">
                                            @if($contractLocked)
                                                Tanggal masih bisa diubah, nomor kontrak tetap.
                                            @else
                                                Simpan tanggal dulu sebelum download atau lanjut. Nomor kontrak dibuat saat tanggal pertama kali disimpan.
                                            @endif
                                        </small>
                                    </div>
                                </form>
                        @endcan

                        <div class="d-flex gap-2">

                            @if($project->project_type == 1)
                                <a href="{{ route('projects.contract.pdf', $project->id) }}"
                                class="btn btn-dark"
                                target="_blank">
                                    <i class="ti ti-download"></i>
                                    Download Kontrak Desain
                                </a>
                            @elseif($project->project_type == 3)
                                <a href="{{ route('projects.contract.buildpdf', $project->id) }}"
                                class="btn btn-dark"
                                target="_blank">
                                    <i class="ti ti-download"></i>
                                    Download Kontrak Build
                                </a>
                            @endif

                            @if(!$contractLocked)
                                <form action="{{ $project->project_type == 1
                                        ? route('projects.contract.next', $project->id)
                                        : route('projects.contract.build.next', $project->id) }}"
                                    method="POST"
                                    class="approve-form"
                                    data-title="Lanjut ke Tahap Berikutnya?"
                                    data-text="Tanggal kontrak akan dikunci dan proses berlanjut.">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-dark"
                                            {{ $contractOffer?->contract_date ? '' : 'disabled' }}
                                            title="{{ $contractOffer?->contract_date ? '' : 'Simpan tanggal kontrak terlebih dahulu' }}">
                                        <i class="ti ti-arrow-right"></i> Lanjut ke Tahap Berikutnya
                                    </button>
                                </form>
                            @else
                                <span class="text-muted fst-italic d-flex align-items-center gap-1">
                                    <i class="ti ti-check"></i>
                                    Tahap kontrak sudah dilanjutkan
                                </span>
                            @endif
                        </div>
                </x-collapse-card>
            </div>
            @endif
            {{-- ini blade section 6. Invoice Termin --}}
            @if(
                ($project?->project_type == 1 && $activeStep >= 7 && $project->offer->approved_at)
                ||
                ($project?->project_type == 2 && $activeStep >= 6)
                ||
                ($project?->project_type == 3 && $activeStep >= 7 && $project->offer->approved_at)
            )
            <div id="invoice" class="step-section">
                <x-collapse-card :title="$invoiceTitle" target="invoice-body">
                        @php
                            $termins = $project->buildTermins->sortBy('termin_no')->values();

                            $firstTermin  = $termins->first();
                            $firstInvoice = $firstTermin
                                ? $project->invoicebuilds->where('termin', $firstTermin->termin_no)->first()
                                : null;
                        @endphp
                        <div class="d-flex gap-2">

                            @if($project->project_type == 1)
                                <a href="{{ route('projects.invoice.pdf', $project->id) }}"
                                class="btn btn-dark"
                                target="_blank">
                                    <i class="ti ti-download"></i>
                                    Download Invoice
                                </a>
                            @endif

                            @if($project->project_type == 2)
                                <a href="{{ route('projects.invoice.rab', $project->id) }}"
                                class="btn btn-dark"
                                target="_blank">
                                    <i class="ti ti-download"></i>
                                    Download Invoice
                                </a>
                            @endif
                            @if($project->project_type == 3)
                                <div class="row">
                                    @foreach($termins as $index => $buildTermin)
                                        @php
                                            $t = $buildTermin->termin_no;
                                            $inv = $project->invoicebuilds->where('termin', $t)->first();

                                            $prevInv = $index > 0
                                                ? $project->invoicebuilds->where('termin', $termins[$index - 1]->termin_no)->first()
                                                : null;
                                            $canDownload = $index == 0 || ($prevInv && $prevInv->downloaded_at);
                                        @endphp

                                        <div class="col-md-3 mb-3">
                                            <div class="card border-0 shadow-sm h-100">
                                                <div class="card-body text-center">
                                                    <h5>Termin {{ $t }}</h5>

                                                    @if($inv)
                                                        <span class="badge
                                                            @if($inv->status == 'approved') bg-success @else bg-warning @endif
                                                            text-white mb-2">
                                                            {{ strtoupper($inv->status) }}
                                                        </span>
                                                        <br>
                                                    @endif

                                                    @if($canDownload)
                                                        <a href="{{ route('projects.invoice.build', ['project' => $project->id, 'termin' => $t]) }}"
                                                        class="btn btn-dark btn-sm mb-2" target="_blank">
                                                            <i class="ti ti-download"></i>
                                                            {{ $inv && $inv->downloaded_at ? 'Lihat Invoice' : 'Download Invoice Termin' }}
                                                        </a>

                                                        @if(
                                                            $inv && $inv->downloaded_at &&
                                                            !$inv->approved_at &&
                                                            ($index == 0 || optional($prevInv)->approved_at)
                                                        )
                                                            <br>
                                                            <form action="{{ route('projects.invoice.build.approve', [$project->id, $inv->id]) }}"
                                                                method="POST"
                                                                class="approve-form"
                                                                data-title="Approve Termin {{ $t }}?"
                                                                data-text="Invoice termin {{ $t }} akan disetujui.">
                                                                @csrf
                                                                <button class="btn btn-success btn-sm">
                                                                    Approve Termin {{ $t }}
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">Belum tersedia</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if(
                                $invoiceDp?->invoice_dp_downloaded_at &&
                                !$invoiceDp?->invoice_dp_approved_at
                            )
                                <form action="{{ route('projects.invoice.approve', $project->id) }}"
                                    method="POST"
                                    class="approve-form"
                                    data-title="Lanjut ke Tahap Berikutnya?"
                                    data-text="Invoice DP akan disetujui dan proses berlanjut.">
                                    @csrf
                                    <button class="btn btn-dark">
                                        <i class="ti ti-arrow-right"></i> Lanjut ke tahap berikutnya
                                    </button>
                                </form>
                            @endif
                            @if($invoiceRab && $invoiceRab->downloaded_at && !$invoiceRab->approved_at)
                                <form action="{{ route('projects.invoice.rab.approve', $project->id) }}" method="POST"
                                    class="approve-form"
                                    data-title="Lanjut ke Tahap Berikutnya?"
                                    data-text="Invoice RAB akan disetujui dan proses berlanjut.">
                                    @csrf
                                    <button class="btn btn-dark">
                                        <i class="ti ti-arrow-right"></i>
                                        Lanjut ke Tahap Berikutnya
                                    </button>
                                </form>
                            @endif
                            @if(
                                $project->project_type == 3 &&
                                $activeStep < 7 &&
                                $firstInvoice && $firstInvoice->downloaded_at
                            )
                            <form action="{{ route('projects.invoice.build.approve', [$project->id, $firstInvoice->id]) }}" method="POST"
                                class="approve-form"
                                data-title="Lanjut ke Tahap Berikutnya?"
                                data-text="Invoice termin akan disetujui dan progres proyek dilanjutkan.">
                                @csrf
                                <button class="btn btn-dark">
                                    <i class="ti ti-arrow-right"></i>
                                    Lanjut ke Tahap Berikutnya
                                </button>
                            </form>
                            @endif
                        </div>
                </x-collapse-card>
            </div>
            @endif
@endunless
            @if(
                ($project?->project_type == 1 && $activeStep >= 8 && $project->offer->approved_at)
                ||
                ($project?->project_type == 2 && $activeStep == 7)
                ||
                (
                    $project?->project_type == 3
                    && $level8?->is_started
                )
                // ($project?->project_type == 3 && $activeStep >= 8 && $project->offer->approved_at)
            )
            <div id="work" class="step-section">
                <x-collapse-card :title="$workTitle" target="work-body" :sticky="false">
                        @if($project->project_type == 1)
                            @include('projects.steps.work-process')
                        @elseif($project->project_type == 2)
                            <x-slot:actions>
                                <button
                                    type="submit"
                                    form="rabForm"
                                    class="btn btn-dark" title="Simpan RAB">
                                    <i class="ti ti-device-floppy me-1"></i>
                                </button>
                            </x-slot:actions>
                            @include('projects.steps.rab-process')
                        @elseif($project->project_type == 3)
                                @include('projects.steps.build-plan')
                        @endif
                    
                </x-collapse-card>
            </div>
            @endif
            @unless($isContractor)
                @if(
                    ($project?->project_type == 1 && $activeStep >= 9)
                    ||
                    ($project?->project_type == 2 && $activeStep >= 9)
                )
                <div id="invoice-final" class="step-section">
                    <x-collapse-card :title="$invoiceFinalTitle" target="invoice-final-body" :sticky="true">
                        <x-slot:actions>
                            @if($project->project_type == 2)
                                @can('ubah data proyek')

                                <div class="d-flex align-items-center gap-2">

                                    <button type="button"
                                            id="btn-edit-rab"
                                            class="btn btn-sm btn-dark"
                                            title="Edit Data">
                                        <i class="ti ti-edit"></i>
                                    </button>

                                    <button type="submit"
                                            form="rab-edit-form"
                                            id="btn-save-rab"
                                            class="btn btn-sm btn-dark d-none"
                                            title="Simpan">
                                        <i class="ti ti-device-floppy"></i>
                                    </button>

                                    <button type="button"
                                            id="btn-cancel-rab"
                                            class="btn btn-sm btn-danger d-none"
                                            title="Batal">
                                        <i class="ti ti-x"></i>
                                    </button>

                                </div>

                                @endcan
                            @endif
                        </x-slot:actions>
                        <div id="rab-view">
                            @if($project->project_type == 2)
                                @include('projects.details.rab-process')
                            @endif
                        </div>
                        <div id="rab-edit" style="display:none;">
                            @if($project->project_type == 2)
                                @include('projects.edit.rab-process')
                            @endif
                        </div>
                        @if($project->project_type == 1)
                        <div class="d-flex gap-2">
                            <a href="{{ route('projects.invoice.final', $project->id) }}"
                            class="btn btn-dark"
                            target="_blank">
                                <i class="ti ti-download"></i>
                                Download Invoice Pelunasan
                            </a>
                            @if(
                                $invoiceFinal &&
                                $invoiceFinal->downloaded_at &&
                                !$invoiceFinal->approved_at
                            )
                            <form action="{{ route('projects.invoice.final.approve', $project->id) }}"
                                method="POST"
                                class="approve-form"
                                data-title="Lanjut ke Tahap Berikutnya?"
                                data-text="Invoice Pelunasan akan disetujui dan proses berlanjut.">
                                @csrf
                                <button type="submit" class="btn btn-dark">
                                    <i class="ti ti-check"></i>
                                    Konfirmasi Pelunasan
                                </button>
                            </form>
                            @endif
                            @if($invoiceFinal?->approved_at)
                            <span class="text-muted fst-italic d-flex align-items-center gap-1">
                                <i class="ti ti-check"></i>
                                Pelunasan Selesai
                            </span>
                            @endif
                        </div>
                        @endif
                    </x-collapse-card>
                </div>
                @endif
                
                @if(
                    (
                        $project?->project_type == 1 && $level9?->is_started && !$ReadOnly
                    )
                    ||
                    (
                        $project?->project_type == 3 && $level9?->is_started
                    )
                )
                <div id="final" class="step-section">
                        <x-collapse-card :title="$finalTitle" target="final-body">
                            <x-slot:actions>
                                
                                @if($project->finalDocument)
                                    @can('ubah data proyek')
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-dark"
                                                onclick="document.getElementById('form-reupload-{{ $project->project_type }}').classList.toggle('d-none')">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                    </div>
                                    @endcan
                                @elseif($project->finalBuild)
                                    @can('ubah data proyek')
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-dark"
                                                onclick="document.getElementById('form-reupload-{{ $project->project_type }}').classList.toggle('d-none')">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                    </div>
                                    @endcan
                                @endif
                            </x-slot:actions>
                            @if($project->project_type == 1)
                                @include('projects.steps.upload-final')
                            @elseif($project->project_type == 3)
                                @include('projects.steps.upload-final-build')
                            @endif
                            @if($final)
                            <div class="alert alert-success mt-4 d-flex align-items-center justify-content-between">
                                <div>
                                    <i class="ti ti-check"></i>
                                    Hasil proyek sudah diupload
                                </div>
                            </div>
                                <div class="d-flex gap-2">
                                    {{-- Download --}}
                                    <a href="{{ Storage::url($final->document_path) }}"
                                    class="btn btn-dark"
                                    target="_blank">
                                        <i class="ti ti-download"></i>Download File
                                    </a>
                                </div>
                            <form id="form-reupload-{{ $project->project_type }}"
                                action="{{ $project->final_route }}"
                                method="POST"
                                enctype="multipart/form-data"
                                class="d-none mt-3">

                                @csrf

                                <div class="col-md-6">
                                    <label class="required">Upload Ulang File</label>
                                    <input type="file"
                                        name="document"
                                        class="form-control"
                                        accept=".zip,.rar,.pdf"
                                        required>
                                </div>
                                <div class="mt-3">
                                    <button class="btn btn-sm btn-dark">
                                        <i class="ti ti-upload"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                            @endif
                        </x-collapse-card>
                </div>
                @endif
            @endunless
        </div>
    </div>
    @if($project?->project_type == 3 && !($isContractor ?? false))
        @include('projects.components.modal-target')
    @endif
@endsection

@push('js')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%'
        });
    });
</script>

<script>
$('#province').change(function () {
var id = $(this).val();
$('#city').html('<option>Loading...</option>');
$('#district').html('<option value="">-- Pilih kecamatan --</option>');
$('#sub_district').html('<option value="">-- Pilih kelurahan --</option>');

if (id) {
$.get('/api/cities/' + id, function (data) {
$('#city').empty().append('<option value="">-- Pilih city --</option>');
$.each(data, function (i, city) {
    $('#city').append('<option value="' + city.id + '">' + city.name + '</option>');
        });
    });
    }
});

$('#city').change(function () {
var id = $(this).val();
$('#district').html('<option>Loading...</option>');
$('#sub_district').html('<option value="">-- Pilih kelurahan --</option>');

if (id) {
    $.get('/api/districts/' + id, function (data) {
        $('#district').empty().append('<option value="">-- Pilih kecamatan --</option>');
        $.each(data, function (i, district) {
            $('#district').append('<option value="' + district.id + '">' + district.name + '</option>');
                });
            });
        }
    });

$('#district').change(function () {
var id = $(this).val();
$('#sub_district').html('<option>Loading...</option>');

    if (id) {
        $.get('/api/sub_districts/' + id, function (data) {
            $('#sub_district').empty().append('<option value="">-- Pilih kelurahan --</option>');
            $.each(data, function (i, sub_district) {
                $('#sub_district').append('<option value="' + sub_district.id + '">' + sub_district.name + '</option>');
            });
        });
    }
});

$('#sub_district').change(function () {
var id = $(this).val();
$('#postal_code').html('<option>Loading...</option>');

if (id) {
    $.get('/api/postal_codes/' + id, function (data) {
        $('#postal_code').empty().append('<option value="">-- Pilih kode pos --</option>');
        $.each(data, function (i, postal_code) {
            $('#postal_code').append('<option value="' + postal_code.id + '">' + postal_code.postal_code + '</option>');
        });
    });
    }
});
</script>
<script>
function initLocationCascade(config) {
    const {
        prefix = '',
        oldProvince,
        oldCity,
        oldDistrict,
        oldSub,
        oldPostal
    } = config;

    const $province = $('#' + prefix + 'province');
    const $city = $('#' + prefix + 'city');
    const $district = $('#' + prefix + 'district');
    const $sub = $('#' + prefix + 'sub_district');
    const $postal = $('#' + prefix + 'postal_code');

    function loadCities(provinceId, selected = null, callback = null) {
        if (!provinceId) return;
        $.get(`/api/cities/${provinceId}`, function (data) {
            $city.empty().append('<option value="">-- Pilih Kota --</option>');
            data.forEach(item => {
                $city.append(`<option value="${item.id}" ${selected == item.id ? 'selected' : ''}>${item.name}</option>`);
            });
            $city.trigger('change.select2');
            if (callback) callback();
        });
    }

    function loadDistricts(cityId, selected = null, callback = null) {
        if (!cityId) return;
        $.get(`/api/districts/${cityId}`, function (data) {
            $district.empty().append('<option value="">-- Pilih Kecamatan --</option>');
            data.forEach(item => {
                $district.append(`<option value="${item.id}" ${selected == item.id ? 'selected' : ''}>${item.name}</option>`);
            });
            $district.trigger('change.select2');
            if (callback) callback();
        });
    }

    function loadSubDistricts(districtId, selected = null, callback = null) {
        if (!districtId) return;
        $.get(`/api/sub_districts/${districtId}`, function (data) {
            $sub.empty().append('<option value="">-- Pilih Kelurahan --</option>');
            data.forEach(item => {
                $sub.append(`<option value="${item.id}" ${selected == item.id ? 'selected' : ''}>${item.name}</option>`);
            });
            $sub.trigger('change.select2');
            if (callback) callback();
        });
    }

    function loadPostalCodes(subId, selected = null) {
        if (!subId) return;
        $.get(`/api/postal_codes/${subId}`, function (data) {
            $postal.empty().append('<option value="">-- Pilih Kode Pos --</option>');
            data.forEach(item => {
                $postal.append(`<option value="${item.id}" ${selected == item.id ? 'selected' : ''}>${item.postal_code}</option>`);
            });
            $postal.trigger('change.select2');
        });
    }
    $province.on('change', function () {
        loadCities(this.value);
    });

    $city.on('change', function () {
        loadDistricts(this.value);
    });

    $district.on('change', function () {
        loadSubDistricts(this.value);
    });

    $sub.on('change', function () {
        loadPostalCodes(this.value);
    });

    // Restore old()
    if (oldProvince) {
        loadCities(oldProvince, oldCity, () => {
            loadDistricts(oldCity, oldDistrict, () => {
                loadSubDistricts(oldDistrict, oldSub, () => {
                    loadPostalCodes(oldSub, oldPostal);
                });
            });
        });
    }
}
</script>

<script>
$(document).ready(function() {
    $('#same_address').on('change', function() {
        if ($(this).is(':checked')) {

            // Ambil data dari wilayah user
            let province = $('#province').val();
            let city = $('#city').val();
            let district = $('#district').val();
            let subdistrict = $('#sub_district').val();
            let postal = $('#postal_code').val();

            let provinceText = $('#province option:selected').text();
            let cityText = $('#city option:selected').text();
            let districtText = $('#district option:selected').text();
            let subdistrictText = $('#sub_district option:selected').text();
            let postalText = $('#postal_code option:selected').text();

            $('#survey_province').append(new Option(provinceText, province, true, true)).trigger('change.select2');

            setTimeout(() => {
                $('#survey_city').append(new Option(cityText, city, true, true)).trigger('change.select2');
            }, 400);

            setTimeout(() => {
                $('#survey_district').append(new Option(districtText, district, true, true)).trigger('change.select2');
            }, 800);

            setTimeout(() => {
                $('#survey_sub_district').append(new Option(subdistrictText, subdistrict, true, true)).trigger('change.select2');
            }, 1200);

            setTimeout(() => {
                $('#survey_postal_code').append(new Option(postalText, postal, true, true)).trigger('change.select2');
            }, 1500);

            // Copy alamat, nama, dan telepon
            $('[name="project_location"]').val($('[name="survey_address"]').val());
            $('[name="shipping_name"]').val($('[name="fullname"]').val());
            $('[name="shipping_phone"]').val($('[name="phone"]').val());

            // Disable field
            $('#survey_province, #survey_city, #survey_district, #survey_sub_district, #survey_postal_code, [name="survey_address"], [name="shipping_name"], [name="shipping_phone"]')
                .attr('readonly', true)
                .addClass('bg-light text-muted');

        } else {
            // Aktifkan kembali jika user batal
            $('#survey_province, #survey_city, #survey_district, #survey_sub_district, #survey_postal_code, [name="survey_address"], [name="shipping_name"], [name="shipping_phone"]')
                .attr('readonly', false)
                .removeClass('bg-light text-muted');
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const fileStores = new Map();

    document.querySelectorAll('.image-input').forEach(input => {
        fileStores.set(input, new DataTransfer());

        input.addEventListener('change', () => {
            const previewEl = document.getElementById(input.dataset.preview);
            const store     = fileStores.get(input);

            const selectedFiles = Array.from(input.files);
            input.value = '';

            selectedFiles.forEach(file => {
                store.items.add(file);

                if (file.type.startsWith("image/")) {

                    const reader = new FileReader();

                    reader.onload = e => {

                        const div = document.createElement('div');
                        div.className = 'position-relative';

                        div.innerHTML = `
                            <img src="${e.target.result}"
                                class="rounded border"
                                style="width:120px;height:120px;object-fit:cover">

                            <button type="button"
                                    class="btn btn-sm btn-danger position-absolute top-0 end-0 remove-image">
                                ×
                            </button>
                        `;

                        div.querySelector('.remove-image').addEventListener('click', () => {
                            const index = Array.from(store.files).findIndex(
                                f => f.name === file.name && f.size === file.size
                            );

                            if (index > -1) {
                                store.items.remove(index);
                                input.files = store.files;
                            }

                            div.remove();
                        });

                        previewEl.appendChild(div);
                    };

                    reader.readAsDataURL(file);

                } else if (file.type === "application/pdf") {

                    const div = document.createElement('div');
                    div.className = 'position-relative';

                    div.innerHTML = `
                        <div class="border rounded d-flex align-items-center justify-content-center"
                            style="width:120px;height:120px;">
                            📄 PDF
                        </div>

                        <button type="button"
                                class="btn btn-sm btn-danger position-absolute top-0 end-0 remove-image">
                            ×
                        </button>
                    `;

                    div.querySelector('.remove-image').addEventListener('click', () => {
                        const index = Array.from(store.files).findIndex(
                            f => f.name === file.name && f.size === file.size
                        );

                        if (index > -1) {
                            store.items.remove(index);
                            input.files = store.files;
                        }

                        div.remove();
                    });

                    previewEl.appendChild(div);
                }
            });

            input.files = store.files;
        });
    });
});
</script>
<script>
// document.addEventListener('DOMContentLoaded', () => {

//     const fileStores = new Map();

//     document.querySelectorAll('.pdf-input').forEach(input => {
//         fileStores.set(input, new DataTransfer());

//         input.addEventListener('change', () => {
//             const previewEl = document.getElementById(input.dataset.preview);
//             const store = fileStores.get(input);

//             const files = Array.from(input.files);
//             input.value = ''; // reset awal

//             files.forEach(file => {
//                 store.items.add(file);

//                 const row = document.createElement('div');
//                 row.className = 'd-flex align-items-center justify-content-between border rounded p-2';

//                 row.innerHTML = `
//                     <div class="d-flex align-items-center gap-2">
//                         <i class="ti ti-file-text fs-4 text-danger"></i>
//                         <span>${file.name}</span>
//                         <small class="text-muted">(${(file.size/1024).toFixed(1)} KB)</small>
//                     </div>
//                     <button type="button" class="btn btn-sm btn-danger">Hapus</button>
//                 `;

//                 row.querySelector('button').addEventListener('click', () => {
//                     const index = Array.from(store.files).findIndex(
//                         f => f.name === file.name && f.size === file.size
//                     );

//                     if (index > -1) {
//                         store.items.remove(index);
//                         input.files = store.files;
//                     }

//                     row.remove();
//                 });

//                 previewEl.appendChild(row);
//             });

//             input.files = store.files;
//         });
//     });
// });
</script>
<script>
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-delete');
    if (!btn) return;

    if (!confirm('Hapus file ini?')) return;

    const id   = btn.dataset.id;
    const type = btn.dataset.type;

    let url = '';
    if (type === 'document') url = `/survey-documents/${id}`;
    if (type === 'image') url = `/survey-images/${id}`;
    if (type === 'documentation') url = `/survey-documentations/${id}`;

fetch(url, {
    method: 'DELETE',
    headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
    }
})
.then(res => {
    if (!res.ok) throw new Error('Gagal hapus');
    btn.closest('.position-relative, .list-group-item').remove();
})
.catch(err => alert('Delete gagal'));
});
</script>

<script>
document.addEventListener('click', function (e) {

    const btn = e.target.closest('.add-row');
    if (!btn) return;

    const tableId = btn.dataset.target;
    const table   = document.getElementById(tableId);
    const tbody   = table.querySelector('tbody');

    const index = tbody.querySelectorAll('tr').length;

    const row = document.createElement('tr');
    row.innerHTML = `
        <td class="row-no text-center">${index + 1}</td>
        <td>
            <textarea name="items[${index}][description]"
                      class="form-control" rows="2"></textarea>
        </td>
        <td>
            <textarea name="items[${index}][remark]"
                      class="form-control" rows="2"></textarea>
        </td>
        <td>
            <button type="button"
                    class="btn btn-sm btn-danger remove-row">-</button>
        </td>
    `;

    tbody.appendChild(row);
});
</script>
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-row');
    if (!btn) return;

    const row   = btn.closest('tr');
    if (row.dataset.fixed === "1") {
        alert('Baris ini tidak bisa dihapus');
        return;
    }
    const tbody = row.closest('tbody');

    row.remove();

    // re-numbering
    tbody.querySelectorAll('tr').forEach((tr, i) => {
        tr.querySelector('.row-no').textContent = i + 1;
    });
});
</script>
<script>
let rabLoaded = false;
let isEditMode = false;

document.addEventListener("DOMContentLoaded", () => {

    const view = document.getElementById("rab-view");
    const edit = document.getElementById("rab-edit");

    const btnEdit = document.getElementById("btn-edit-rab");
    const btnSave = document.getElementById("btn-save-rab");
    const btnCancel = document.getElementById("btn-cancel-rab");

    function enterEditMode() {

        view.style.display = "none";
        edit.style.display = "block";

        btnEdit.classList.add("d-none");
        btnSave.classList.remove("d-none");
        btnCancel.classList.remove("d-none");

        if (!rabLoaded) {

            const rabId = @json($rab?->id);

            fetch(`/rab/${rabId}/structure`)
                .then(res => res.json())
                .then(data => {

                    loadExistingRab(data);

                    setTimeout(() => {
                        initRabEdit();
                    }, 100);

                    rabLoaded = true;
                });

        } else {

            setTimeout(() => {
                initRabEdit();
            }, 100);

        }

        isEditMode = true;
    }

    function exitEditMode() {

        edit.style.display = "none";
        view.style.display = "block";

        btnEdit.classList.remove("d-none");
        btnSave.classList.add("d-none");
        btnCancel.classList.add("d-none");

        isEditMode = false;
    }

    btnEdit.addEventListener("click", enterEditMode);

    btnCancel.addEventListener("click", () => {

        // kalau ingin reload data dari server saat cancel
        // location.reload();

        exitEditMode();
    });

});
</script>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const view = document.getElementById("project-view");
    const edit = document.getElementById("project-edit");

    document.getElementById("btn-edit-project")?.addEventListener("click", () => {
        view.style.display = "none";
        edit.style.display = "block";
    });

    document.getElementById("btn-cancel-project")?.addEventListener("click", () => {
        edit.style.display = "none";
        view.style.display = "block";
    });

});
</script>
<script>
document.addEventListener("DOMContentLoaded", () => {

    const view = document.getElementById("consultation-view");
    const edit = document.getElementById("consultation-edit");

    document.getElementById("btn-edit-consultation")?.addEventListener("click", () => {
        view.style.display = "none";
        edit.style.display = "block";
    });

    document.getElementById("btn-cancel-consultation")?.addEventListener("click", () => {
        edit.style.display = "none";
        view.style.display = "block";
    });

});
</script>
<script>
document.addEventListener("DOMContentLoaded", () => {

    const view = document.getElementById("planning-view");
    const edit = document.getElementById("planning-edit");

    document.getElementById("btn-edit-planning")?.addEventListener("click", () => {
        view.style.display = "none";
        edit.style.display = "block";
    });

    document.getElementById("btn-cancel-planning")?.addEventListener("click", () => {
        edit.style.display = "none";
        view.style.display = "block";
    });

});
</script>
<script>
document.addEventListener("DOMContentLoaded", () => {

    const view = document.getElementById("survey-view");
    const edit = document.getElementById("survey-edit");

    document.getElementById("btn-edit-survey")?.addEventListener("click", () => {
        view.style.display = "none";
        edit.style.display = "block";
    });

    document.getElementById("btn-cancel-survey")?.addEventListener("click", () => {
        edit.style.display = "none";
        view.style.display = "block";
    });

});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.btn-toggle-offer').forEach(button => {

        button.addEventListener('click', function () {

            const viewId = this.dataset.view;
            const editId = this.dataset.edit;

            const viewEl = document.getElementById(viewId);
            const editEl = document.getElementById(editId);

            if (!viewEl || !editEl) {
                console.error('Element tidak ditemukan:', {
                    viewId,
                    editId
                });
                return;
            }

            viewEl.style.display = 'none';
            editEl.style.display = 'block';

        });

    });

    document.addEventListener('click', function (e) {

        const cancelButton = e.target.closest('.btn-cancel');

        if (!cancelButton) return;

        e.preventDefault();

        const viewEl = document.getElementById('offer-view');
        const editEl = document.getElementById('offer-edit');

        if (!viewEl || !editEl) return;

        editEl.style.display = 'none';
        viewEl.style.display = 'block';

    });

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.btn-toggle-termin').forEach(button => {

        button.addEventListener('click', function () {

            const viewId = this.dataset.view;
            const editId = this.dataset.edit;

            const viewEl = document.getElementById(viewId);
            const editEl = document.getElementById(editId);

            if (!viewEl || !editEl) {
                console.error('Element tidak ditemukan:', {
                    viewId,
                    editId
                });
                return;
            }

            viewEl.style.display = 'none';
            editEl.style.display = 'block';

        });

    });

    document.addEventListener('click', function (e) {

        const cancelButton = e.target.closest('.btn-cancel');

        if (!cancelButton) return;

        e.preventDefault();

        const viewEl = document.getElementById('termin-view');
        const editEl = document.getElementById('termin-edit');

        if (!viewEl || !editEl) return;

        editEl.style.display = 'none';
        viewEl.style.display = 'block';

    });

});
</script>
<script>
document.querySelectorAll('.preview-image').forEach(img => {
    img.addEventListener('click', function () {
        document.getElementById('imageModal').style.display = 'flex';
        document.getElementById('modalImage').src = this.dataset.src;
    });
});

document.getElementById('closeModal').onclick = function () {
    document.getElementById('imageModal').style.display = 'none';
};
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const editBtn = document.getElementById('btn-edit-final');
    const fileInput = document.querySelector('input[name="document"]');

    if (editBtn && fileInput) {
        // awalnya disable
        fileInput.disabled = true;

        editBtn.addEventListener('click', function () {
            fileInput.disabled = false;
            fileInput.focus();
        });
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.approve-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            Swal.fire({
                title: form.dataset.title || 'Apakah Anda yakin?',
                text: form.dataset.text || 'Proses ini akan dilanjutkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#212529',
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    form.submit();
                }
            });
        });
    });
});
</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {

        document.querySelectorAll(".btn-toggle-card").forEach(btn => {

            btn.addEventListener("click", function () {

                const target = document.querySelector(
                    this.dataset.target
                );

                if(!target) return;

                // TOGGLE
                target.classList.toggle("d-none");

                // ICON
                const icon = this.querySelector("i");

                if(target.classList.contains("d-none")){

                    icon.classList.remove("ti-chevron-up");
                    icon.classList.add("ti-chevron-down");

                }else{

                    icon.classList.remove("ti-chevron-down");
                    icon.classList.add("ti-chevron-up");

                }

            });

        });

    });
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const projectId = new URLSearchParams(location.search).get('project_id') || '';
    const key = 'posisi:' + location.pathname + ':' + projectId;
    const cards = () => [...document.querySelectorAll('.collapse-card-body')];
    const details = () => [...document.querySelectorAll('.collapse-card-body details')];

    history.scrollRestoration = 'manual';

    const saved = JSON.parse(sessionStorage.getItem(key) || 'null');

    if (saved) {
        // buka lagi card yang sebelumnya terbuka
        saved.open.forEach(id => {
            document.getElementById(id)?.classList.remove('d-none');
            document.querySelector(`.btn-toggle-card[data-target="#${id}"] i`)
                ?.classList.replace('ti-chevron-down', 'ti-chevron-up');
        });
        details().forEach((d, i) => d.open = saved.details[i] ?? d.open);

        // kembali ke posisi terakhir, setelah halaman selesai dimuat
        window.addEventListener('load', () => setTimeout(() => {
            const card = document.getElementById(saved.card)?.closest('.card');
            if (card) {
                window.scrollBy({ top: card.getBoundingClientRect().top - saved.top, behavior: 'instant' });
            }
        }, 100));
    }

    window.addEventListener('pagehide', () => {
        // card yang sedang dilihat user
        const aktif = cards()
            .filter(b => b.closest('.card').getBoundingClientRect().top < innerHeight / 2)
            .pop();

        sessionStorage.setItem(key, JSON.stringify({
            open: cards().filter(b => !b.classList.contains('d-none')).map(b => b.id),
            details: details().map(d => d.open),
            card: aktif?.id,
            top: aktif?.closest('.card').getBoundingClientRect().top,
        }));
    });
});
</script>
@endpush