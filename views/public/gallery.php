<?php
global $lang, $db;
$pageTitle = 'Gallery';
$pageDescription = 'Browse the SafeCore Safety Academy photo gallery - training sessions, campus facilities, events, and student activities.';
ob_start();

$galleryDir = BASE_PATH . '/uploads/gallery';
$images = [];
if (is_dir($galleryDir)) {
    $files = glob($galleryDir . '/*.{jpeg,jpg,png,webp,gif}', GLOB_BRACE);
    sort($files);
    foreach ($files as $f) {
        $images[] = '/uploads/gallery/' . basename($f);
    }
}
$totalImages = count($images);
?>

<section class="sc-hero-gradient-anim position-relative overflow-hidden" style="min-height: 40vh; display: flex; align-items: center;">
  <div class="container position-relative text-center" style="z-index: 2;">
    <span class="badge bg-warning text-dark px-3 py-2 mb-3 fs-6 rounded-pill shadow-sm">
      <i class="fas fa-images me-1"></i> Photo Gallery
    </span>
    <h1 class="display-4 fw-bold text-white mb-3">Site Visits & Offline Training</h1>
    <p class="lead text-white opacity-75 mb-0">Real-world safety training sessions and industrial site visits by SafeCore Academy</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <span class="text-muted"><i class="fas fa-camera me-1"></i> <?php echo $totalImages; ?> Photos</span>
    </div>

    <?php if (empty($images)): ?>
      <div class="text-center py-5">
        <i class="fas fa-images fa-4x text-muted mb-3"></i>
        <h5 class="text-muted">No photos available yet</h5>
      </div>
    <?php else: ?>
      <div class="row g-3" id="galleryGrid">
        <?php foreach ($images as $idx => $img): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <div class="gallery-item" onclick="openLightbox(<?php echo $idx; ?>)">
              <img src="<?php echo sanitize($img); ?>" alt="Gallery Photo <?php echo $idx + 1; ?>" loading="lazy">
              <div class="gallery-overlay">
                <i class="fas fa-search-plus fa-2x"></i>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="gallery-lightbox" id="galleryLightbox" onclick="closeLightbox(event)">
  <button class="lightbox-close" onclick="closeLightbox(event)"><i class="fas fa-times"></i></button>
  <button class="lightbox-nav lightbox-prev" onclick="event.stopPropagation();navLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
  <button class="lightbox-nav lightbox-next" onclick="event.stopPropagation();navLightbox(1)"><i class="fas fa-chevron-right"></i></button>
  <div class="lightbox-content" onclick="event.stopPropagation()">
    <img id="lightboxImg" src="" alt="Gallery Photo">
    <div class="lightbox-counter" id="lightboxCounter"></div>
  </div>
</div>

<style>
.gallery-item {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  aspect-ratio: 1;
  background: #f0f0f0;
}
.gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}
.gallery-item:hover img {
  transform: scale(1.08);
}
.gallery-overlay {
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  opacity: 0;
  transition: opacity 0.3s ease;
}
.gallery-item:hover .gallery-overlay {
  opacity: 1;
}

.gallery-lightbox {
  display: none;
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.95);
  z-index: 99999;
  align-items: center;
  justify-content: center;
}
.gallery-lightbox.active {
  display: flex;
}
.lightbox-close {
  position: absolute;
  top: 20px;
  right: 20px;
  background: none;
  border: none;
  color: #fff;
  font-size: 28px;
  cursor: pointer;
  z-index: 10;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: background 0.2s;
}
.lightbox-close:hover { background: rgba(255,255,255,0.15); }
.lightbox-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255,255,255,0.1);
  border: none;
  color: #fff;
  font-size: 24px;
  cursor: pointer;
  z-index: 10;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: background 0.2s;
}
.lightbox-nav:hover { background: rgba(255,255,255,0.25); }
.lightbox-prev { left: 20px; }
.lightbox-next { right: 20px; }
.lightbox-content {
  max-width: 90vw;
  max-height: 90vh;
  text-align: center;
}
.lightbox-content img {
  max-width: 90vw;
  max-height: 85vh;
  object-fit: contain;
  border-radius: 8px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.5);
}
.lightbox-counter {
  color: rgba(255,255,255,0.7);
  margin-top: 12px;
  font-size: 14px;
}

@media (max-width: 768px) {
  .lightbox-nav { width: 40px; height: 40px; font-size: 18px; }
  .lightbox-prev { left: 8px; }
  .lightbox-next { right: 8px; }
}
</style>

<script>
var galleryImages = <?php echo json_encode(array_values($images)); ?>;
var currentIndex = 0;

function openLightbox(idx) {
  currentIndex = idx;
  var lb = document.getElementById('galleryLightbox');
  document.getElementById('lightboxImg').src = galleryImages[idx];
  document.getElementById('lightboxCounter').textContent = (idx + 1) + ' / ' + galleryImages.length;
  lb.classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeLightbox(e) {
  if (e) e.stopPropagation();
  document.getElementById('galleryLightbox').classList.remove('active');
  document.body.style.overflow = '';
}

function navLightbox(dir) {
  currentIndex = (currentIndex + dir + galleryImages.length) % galleryImages.length;
  document.getElementById('lightboxImg').src = galleryImages[currentIndex];
  document.getElementById('lightboxCounter').textContent = (currentIndex + 1) + ' / ' + galleryImages.length;
}

document.addEventListener('keydown', function(e) {
  if (!document.getElementById('galleryLightbox').classList.contains('active')) return;
  if (e.key === 'Escape') closeLightbox(e);
  if (e.key === 'ArrowLeft') navLightbox(-1);
  if (e.key === 'ArrowRight') navLightbox(1);
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
