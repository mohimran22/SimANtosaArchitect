{{-- resources/views/projects/rab/partials/image-viewer.blade.php --}}
@once
<div id="imageViewer" class="image-viewer d-none">
    <div class="viewer-toolbar">
        <button type="button" onclick="zoomOut()">-</button>
        <button type="button" onclick="zoomIn()">+</button>
        <button type="button" onclick="closeViewer()">✕</button>
    </div>

    <button type="button" class="viewer-prev" onclick="prevImage()">‹</button>

    <div class="viewer-stage">
        <img id="viewerImage" alt="">
    </div>

    <button type="button" class="viewer-next" onclick="nextImage()">›</button>
</div>

@push('js')
<script>
    let viewerImages = [];
    let currentIndex = 0;
    let scale = 1;

    // pindahkan ke body agar tidak ikut tersembunyi oleh tab/card induknya
    document.body.appendChild(document.getElementById('imageViewer'));

    function showImage() {
        scale = 1;
        document.getElementById('viewerImage').src = viewerImages[currentIndex];
        updateZoom();
    }

    function openViewer(images, index = 0) {
        viewerImages = images;
        currentIndex = parseInt(index, 10);
        showImage();
        document.getElementById('imageViewer').classList.remove('d-none');
    }

    function closeViewer() {
        document.getElementById('imageViewer').classList.add('d-none');
    }

    function nextImage() {
        currentIndex = (currentIndex + 1) % viewerImages.length;
        showImage();
    }

    function prevImage() {
        currentIndex = (currentIndex - 1 + viewerImages.length) % viewerImages.length;
        showImage();
    }

    function zoomIn() {
        scale += 0.2;
        updateZoom();
    }

    function zoomOut() {
        scale = Math.max(1, scale - 0.2);
        updateZoom();
    }

    function updateZoom() {
        document.getElementById('viewerImage').style.transform = `scale(${scale})`;
    }

    document.addEventListener('keydown', function (e) {
        if (document.getElementById('imageViewer').classList.contains('d-none')) return;

        if (e.key === 'ArrowRight') nextImage();
        if (e.key === 'ArrowLeft') prevImage();
        if (e.key === 'Escape') closeViewer();
    });
</script>
@endpush
@endonce