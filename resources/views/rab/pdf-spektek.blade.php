<h3 style="text-align:center; margin-bottom:15px;">
    SPESIFIKASI TEKNIS MATERIAL
</h3>

<table>
    <thead class="thead-dark">
        <tr>
            <th width="6%">NO</th>
            <th width="34%">URAIAN</th>
            <th width="25%">SPESIFIKASI / MERK</th>
            <th width="35%">ILUSTRASI</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rab->specifications as $spec)
            @php
                $imageFile = $spec->image_path
                    ? public_path('storage/' . $spec->image_path)
                    : null;
            @endphp
            <tr>
                <td align="center">{{ $loop->iteration }}</td>
                <td>{{ $spec->uraian }}</td>
                <td align="center">{{ $spec->spesifikasi ?: '-' }}</td>
                <td align="center" style="height:130px;">
                    @if($imageFile && file_exists($imageFile))
                        <img src="{{ $imageFile }}"
                             style="max-width:180px; max-height:120px;">
                    @else
                        -
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>