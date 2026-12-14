<video id="video-background" autoplay muted loop playsinline preload="auto">
  <source src="assets/video/padel-bg.mp4" type="video/mp4">
</video>
<div class="video-overlay"></div>
<script>
  (function () {
    var v = document.getElementById('video-background');
    var s = v.querySelector('source');
    s.addEventListener('error', function () {
      console.error('Video GAGAL dimuat. URL:', v.currentSrc || s.src);
    });
    v.play().then(function () {
      console.log('Video berjalan.');
    }).catch(function (err) {
      console.error('Video diblokir/gagal play:', err.name, err.message);
    });
  })();
</script>