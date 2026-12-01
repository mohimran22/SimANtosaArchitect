@if($rab->specifications->isNotEmpty())
@include('projects.partials.image-viewer')
    @php
        // daftar URL gambar untuk image viewer
        $specImages = $rab->specifications
            ->pluck('image_path')
            ->filter()
            ->map(fn ($path) => asset('storage/' . $path))
            ->values();

        $imageIndex = 0;
    @endphp

    <h2 class="fw-bold mt-5 mb-3">Spesifikasi Teknis</h2>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th class="text-center" width="50">NO</th>
                    <th>URAIAN</th>
                    <th class="text-center">SPESIFIKASI / MERK</th>
                    <th class="text-center" width="260">ILUSTRASI</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rab->specifications as $spec)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $spec->uraian }}</td>
                        <td class="text-center">{{ $spec->spesifikasi ?: '-' }}</td>
                        <td class="text-center">
                            @if($spec->image_path)
                                <img src="{{ asset('storage/' . $spec->image_path) }}"
                                     alt="{{ $spec->uraian }}"
                                     class="img-thumbnail"
                                     style="max-height: 150px; cursor: pointer"
                                     onclick="openViewer({{ Js::from($specImages) }}, {{ $imageIndex }})">
                                @php $imageIndex++; @endphp
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif