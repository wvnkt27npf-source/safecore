<?php
global $auth, $lang;
$auth->requireAuth('student');
$pageTitle = 'Offline Videos';
ob_start();
?>

<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1"><i class="fas fa-cloud-download-alt text-primary me-2"></i>Offline Videos</h4>
      <p class="text-muted mb-0">Saved presentations available for offline viewing</p>
    </div>
    <div>
      <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2" id="offlineCount">
        <i class="fas fa-database me-1"></i><span id="countText">Loading...</span>
      </span>
    </div>
  </div>

  <div id="offlineLoading" class="text-center py-5">
    <div class="spinner-border text-primary mb-3" role="status"></div>
    <p class="text-muted">Loading saved videos...</p>
  </div>

  <div id="offlineEmpty" class="text-center py-5" style="display:none;">
    <i class="fas fa-cloud-download-alt fa-4x text-muted mb-3" style="opacity:0.3;"></i>
    <h5 class="text-muted">No Offline Videos Saved</h5>
    <p class="text-muted mb-3">Save presentations from your course lessons to watch them offline anytime.</p>
    <a href="/student/courses" class="btn btn-primary">
      <i class="fas fa-book-open me-2"></i>Go to My Courses
    </a>
  </div>

  <div id="offlineList" class="row g-3" style="display:none;"></div>
</div>

<script>
function openOfflineDB() {
  return new Promise(function(resolve, reject) {
    var req = indexedDB.open('SafeCoreOffline', 2);
    req.onupgradeneeded = function(e) {
      var db = e.target.result;
      if (!db.objectStoreNames.contains('lessons')) {
        db.createObjectStore('lessons', { keyPath: 'id' });
      }
    };
    req.onsuccess = function(e) { resolve(e.target.result); };
    req.onerror = function(e) { reject(e.target.error); };
  });
}

var ALL_LANGUAGES = {
  'en':'English', 'hi':'Hindi', 'ta':'Tamil', 'te':'Telugu',
  'bn':'Bengali', 'mr':'Marathi', 'gu':'Gujarati', 'kn':'Kannada',
  'ml':'Malayalam', 'pa':'Punjabi', 'or':'Odia', 'as':'Assamese',
  'ur':'Urdu', 'ne':'Nepali', 'si':'Sinhala', 'ar':'Arabic',
  'fr':'French', 'es':'Spanish', 'de':'German', 'zh':'Chinese'
};

function getLangName(code) {
  return ALL_LANGUAGES[code] || code;
}

function formatDate(dateStr) {
  try {
    var d = new Date(dateStr);
    return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  } catch(e) { return dateStr; }
}

function formatSize(bytes) {
  if (!bytes || bytes < 1024) return '< 1 KB';
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / 1048576).toFixed(1) + ' MB';
}

function estimateSize(item) {
  var size = 0;
  if (item.slides) {
    item.slides.forEach(function(s) {
      if (s.imageBlob) size += s.imageBlob.size || 0;
      if (s.audioBlob) size += s.audioBlob.size || 0;
    });
  }
  return size;
}

async function loadOfflineVideos() {
  var loadingEl = document.getElementById('offlineLoading');
  var emptyEl = document.getElementById('offlineEmpty');
  var listEl = document.getElementById('offlineList');
  var countText = document.getElementById('countText');

  try {
    var db = await openOfflineDB();
    var tx = db.transaction('lessons', 'readonly');
    var store = tx.objectStore('lessons');
    var items = await new Promise(function(resolve, reject) {
      var req = store.getAll();
      req.onsuccess = function() { resolve(req.result || []); };
      req.onerror = function() { reject(req.error); };
    });

    loadingEl.style.display = 'none';

    if (items.length === 0) {
      emptyEl.style.display = 'block';
      countText.textContent = '0 saved';
      return;
    }

    countText.textContent = items.length + ' saved';
    listEl.style.display = 'flex';
    listEl.innerHTML = '';

    items.sort(function(a, b) {
      return new Date(b.savedAt || 0) - new Date(a.savedAt || 0);
    });

    items.forEach(function(item) {
      var viewLang = item.viewLang || item.lang || 'en';
      var audioLang = item.audioLang || item.lang || 'en';
      var size = estimateSize(item);
      var slideCount = item.totalSlides || (item.slides ? item.slides.length : 0);
      var thumbUrl = '';
      if (item.slides && item.slides[0] && item.slides[0].imageBlob) {
        thumbUrl = URL.createObjectURL(item.slides[0].imageBlob);
      }

      var col = document.createElement('div');
      col.className = 'col-md-6 col-lg-4';
      col.innerHTML =
        '<div class="card border-0 shadow-sm h-100 offline-video-card">' +
          '<div class="position-relative">' +
            (thumbUrl
              ? '<img src="' + thumbUrl + '" class="card-img-top" style="height:160px;object-fit:cover;border-radius:8px 8px 0 0;">'
              : '<div class="card-img-top d-flex align-items-center justify-content-center" style="height:160px;background:linear-gradient(135deg,#1a1a2e,#16213e);border-radius:8px 8px 0 0;"><i class="fas fa-play-circle fa-3x text-white" style="opacity:0.5;"></i></div>') +
            '<span class="position-absolute top-0 end-0 m-2 badge bg-success"><i class="fas fa-check-circle me-1"></i>Saved</span>' +
          '</div>' +
          '<div class="card-body">' +
            '<h6 class="fw-bold mb-2 text-truncate">' + (item.lessonTitle || 'Lesson') + '</h6>' +
            '<div class="d-flex flex-wrap gap-2 mb-2">' +
              '<span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-eye me-1"></i>' + getLangName(viewLang) + '</span>' +
              '<span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-headphones me-1"></i>' + getLangName(audioLang) + '</span>' +
              '<span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="fas fa-images me-1"></i>' + slideCount + ' slides</span>' +
            '</div>' +
            '<div class="d-flex justify-content-between align-items-center text-muted small mb-3">' +
              '<span><i class="fas fa-clock me-1"></i>' + formatDate(item.savedAt) + '</span>' +
              '<span><i class="fas fa-database me-1"></i>' + formatSize(size) + '</span>' +
            '</div>' +
            '<div class="d-flex gap-2">' +
              '<a href="/student/lessons/' + encodeURIComponent(item.lessonId) + '/ppt?type=' + (item.contentType || 'ppt') + '&offline=1&viewLang=' + encodeURIComponent(viewLang) + '&audioLang=' + encodeURIComponent(audioLang) + '" class="btn btn-primary btn-sm flex-fill">' +
                '<i class="fas fa-play me-1"></i>Watch' +
              '</a>' +
              '<button class="btn btn-outline-danger btn-sm" onclick="removeOffline(\'' + item.id.replace(/'/g, "\\'") + '\', this)" title="Remove from offline">' +
                '<i class="fas fa-trash-alt"></i>' +
              '</button>' +
            '</div>' +
          '</div>' +
        '</div>';
      listEl.appendChild(col);
    });

  } catch(e) {
    loadingEl.style.display = 'none';
    emptyEl.style.display = 'block';
    countText.textContent = 'Error';
    console.error('Offline DB error:', e);
  }
}

async function removeOffline(id, btn) {
  if (!confirm('Remove this video from offline storage?')) return;
  try {
    var db = await openOfflineDB();
    var tx = db.transaction('lessons', 'readwrite');
    var store = tx.objectStore('lessons');
    store.delete(id);
    await new Promise(function(resolve, reject) {
      tx.oncomplete = resolve;
      tx.onerror = function() { reject(tx.error); };
    });
    if (typeof toastr !== 'undefined') {
      toastr.info('Video removed from offline storage', 'Removed');
    }
    var card = btn.closest('.col-md-6');
    if (card) {
      card.style.transition = 'opacity 0.3s, transform 0.3s';
      card.style.opacity = '0';
      card.style.transform = 'scale(0.9)';
      setTimeout(function() {
        card.remove();
        var remaining = document.querySelectorAll('#offlineList .col-md-6');
        document.getElementById('countText').textContent = remaining.length + ' saved';
        if (remaining.length === 0) {
          document.getElementById('offlineList').style.display = 'none';
          document.getElementById('offlineEmpty').style.display = 'block';
        }
      }, 300);
    }
  } catch(e) {
    if (typeof toastr !== 'undefined') {
      toastr.error('Failed to remove: ' + e.message, 'Error');
    }
  }
}

loadOfflineVideos();
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/student.php';
?>
