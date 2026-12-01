<div id="buildSpecSection" class="mb-4 d-none">
    <h4 class="fw-bold mb-3">Spesifikasi Teknis Material</h4>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th width="50">NO</th>
                    <th>URAIAN</th>
                    <th>SPESIFIKASI / MERK</th>
                    <th width="260">ILUSTRASI</th>
                </tr>
            </thead>
            <tbody id="buildSpecBody"></tbody>
        </table>
    </div>
</div>

@push('js')
<script>
    function renderBuildSpecs(specs = []) {
        const tbody = $('#buildSpecBody').empty();

        $('#buildSpecSection').toggleClass('d-none', specs.length === 0);

        specs.forEach((spec, index) => {
            const imageCell = $('<td class="text-center">');

            if (spec.image_url) {
                const link = $('<a target="_blank">').attr('href', spec.image_url);

                $('<img class="img-thumbnail" style="max-height:150px">')
                    .attr({ src: spec.image_url, alt: spec.uraian })
                    .appendTo(link);

                imageCell.append(link);
            } else {
                imageCell.text('-');
            }

            $('<tr>')
                .append($('<td class="text-center">').text(index + 1))
                .append($('<td>').text(spec.uraian))
                .append($('<td>').text(spec.spesifikasi || '-'))
                .append(imageCell)
                .appendTo(tbody);
        });
    }
</script>
@endpush