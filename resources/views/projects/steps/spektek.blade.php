{{-- resources/views/projects/rab/partials/spektek.blade.php --}}
{{-- Create: tanpa parameter. Edit: kirim ['specs' => $rab->specifications] --}}
@php
    $existing = collect($specs ?? []);

    $imageUrls = $existing
        ->filter(fn ($s) => $s->image_path)
        ->mapWithKeys(fn ($s) => [$s->id => asset('storage/' . $s->image_path)]);

    // setelah validasi gagal pakai isian terakhir, selain itu pakai data database
    $rows = session()->hasOldInput()
        ? array_values(old('specs', []))
        : $existing->map(fn ($s) => [
            'id' => $s->id,
            'uraian' => $s->uraian,
            'spesifikasi' => $s->spesifikasi,
        ])->values()->all();

    $rows = collect($rows)
        ->map(fn ($row) => $row + ['image_url' => $imageUrls[$row['id'] ?? 0] ?? null])
        ->all();
@endphp

<div class="mt-4 mb-4" data-spek data-rows="{{ json_encode($rows) }}">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Spesifikasi Teknis</h2>
        <button type="button" class="btn btn-dark btn-sm spec-add" data-bs-toggle="tooltip" title="Tambah Spesifikasi">
            <i class="ti ti-plus"></i>
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th style="width: 60px">NO</th>
                    <th>URAIAN</th>
                    <th>SPESIFIKASI / MERK</th>
                    <th style="width: 260px">ILUSTRASI</th>
                    <th style="width: 60px"></th>
                </tr>
            </thead>
            <tbody class="spec-body"></tbody>
        </table>
    </div>

    <template class="spec-template">
        <tr class="spec-row">
            <td class="text-center spec-no"></td>
            <td>
                <input type="hidden" data-field="id">
                <input type="text" class="form-control" data-field="uraian"
                       placeholder="Contoh: Material Alam" maxlength="255" required>
            </td>
            <td>
                <input type="text" class="form-control" data-field="spesifikasi"
                       placeholder="Contoh: Lokal Banyuwangi" maxlength="255">
            </td>
            <td class="spec-image-cell">
                <div class="d-flex flex-column align-items-start gap-2">

                    <img class="spec-preview img-thumbnail d-none"
                        style="max-height: 120px; max-width: 220px;"
                        alt="Preview ilustrasi">

                    <div class="d-flex align-items-center gap-2">
                        <input type="file"
                            class="d-none spec-image-input"
                            data-field="image"
                            accept="image/jpeg,image/png">

                        <button type="button"
                                class="btn btn-icon btn-sm btn-ghost-dark spec-upload-image"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                title="Upload gambar">
                            <i class="ti ti-photo-plus"></i>
                        </button>

                        <label class="spec-remove-image small mb-0 d-none">
                            <input type="checkbox"
                                data-field="remove_image"
                                value="1">
                            Hapus gambar
                        </label>
                    </div>
                </div>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger spec-remove">−</button>
            </td>
        </tr>
    </template>
</div>

@once
@push('js')
<script>

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-spek]').forEach(initSpek);

    function initSpek(wrapper) {
        const body = wrapper.querySelector('.spec-body');
        const template = wrapper.querySelector('.spec-template');
        let specIndex = 0;

        function renumber() {
            body.querySelectorAll('.spec-no').forEach((cell, i) => {
                cell.textContent = i + 1;
            });
        }

        function showPreview(row, url) {
            const preview = row.querySelector('.spec-preview');

            if (url) {
                preview.src = url;
            } else {
                preview.removeAttribute('src');
            }

            preview.classList.toggle('d-none', !url);
        }

        function addRow(data = {}) {
            const row = template.content.firstElementChild.cloneNode(true);
            const index = specIndex++;

            row.querySelectorAll('[data-field]').forEach(input => {
                const field = input.dataset.field;
                input.name = `specs[${index}][${field}]`;

                if (input.type === 'checkbox') {
                    input.checked = Boolean(data[field]);
                } else if (input.type !== 'file') {
                    input.value = data[field] ?? '';
                }
            });

            if (data.image_url) {
                row.dataset.imageUrl = data.image_url;
                row.querySelector('.spec-remove-image').classList.remove('d-none');
                showPreview(row, data.image_url);
            }

            body.appendChild(row);
            renumber();
        }

        wrapper.querySelector('.spec-add')
            .addEventListener('click', () => addRow());

        body.addEventListener('click', function (event) {
            // Upload gambar
            const uploadButton = event.target.closest('.spec-upload-image');

            if (uploadButton) {
                const row = uploadButton.closest('.spec-row');
                row.querySelector('.spec-image-input').click();
                return;
            }

            // Hapus baris
            const button = event.target.closest('.spec-remove');

            if (!button) return;

            button.closest('.spec-row').remove();
            renumber();
        });

        body.addEventListener('change', function (event) {
            const input = event.target;
            if (input.type !== 'file') return;

            const row = input.closest('.spec-row');
            const file = input.files[0];

            // Preview gambar baru atau kembali ke gambar lama
            showPreview(
                row,
                file ? URL.createObjectURL(file) : row.dataset.imageUrl
            );

            if (file) {
                row.querySelector('.spec-remove-image')
                    .classList.remove('d-none');
            }
        });

        JSON.parse(wrapper.dataset.rows).forEach(row => addRow(row));
    }
});

</script>
@endpush
@endonce