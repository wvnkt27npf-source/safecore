<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Image Library';

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h4 class="mb-0"><i class="fas fa-images me-2"></i>Image Library</h4>
  <div class="d-flex gap-2 flex-wrap">
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('uploadImageInput').click()">
      <i class="fas fa-upload me-1"></i>Upload Image
    </button>
    <input type="file" id="uploadImageInput" accept="image/*" style="display:none;" onchange="uploadImage(this)">
    <select class="form-select form-select-sm" style="width:auto;" id="filterFolder">
      <option value="">All Folders</option>
    </select>
    <select class="form-select form-select-sm" style="width:auto;" id="filterType">
      <option value="">All Types</option>
      <option value="unoptimized">Unoptimized Only</option>
      <option value="webp">Optimized Only</option>
    </select>
    <button class="btn btn-info btn-sm" id="fixLinksBtn" title="Find and fix old image references">
      <i class="fas fa-link me-1"></i>Fix Links
    </button>
    <button class="btn btn-success btn-sm" id="optimizeAllBtn">
      <i class="fas fa-magic me-1"></i>Optimize All
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(78,115,223,0.1);">
          <i class="fas fa-images" style="color:#4e73df;font-size:1.1rem;"></i>
        </div>
        <div>
          <div class="fw-bold fs-5" id="statTotal">-</div>
          <small class="text-muted">Total</small>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(54,185,204,0.1);">
          <i class="fas fa-database" style="color:#36b9cc;font-size:1.1rem;"></i>
        </div>
        <div>
          <div class="fw-bold fs-5" id="statSize">-</div>
          <small class="text-muted">Total Size</small>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(28,200,138,0.1);">
          <i class="fas fa-check-circle" style="color:#1cc88a;font-size:1.1rem;"></i>
        </div>
        <div>
          <div class="fw-bold fs-5 text-success" id="statOptimized">-</div>
          <small class="text-muted">Optimized</small>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3 d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(246,194,62,0.1);">
          <i class="fas fa-exclamation-circle" style="color:#f6c23e;font-size:1.1rem;"></i>
        </div>
        <div>
          <div class="fw-bold fs-5 text-warning" id="statUnoptimized">-</div>
          <small class="text-muted">Unoptimized</small>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="bulkProgress" style="display:none;" class="mb-3">
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between mb-1">
        <small class="fw-medium" id="bulkProgressLabel">Optimizing images...</small>
        <small id="bulkProgressPct">0%</small>
      </div>
      <div class="progress" style="height:8px;">
        <div class="progress-bar bg-success" id="bulkProgressBar" style="width:0%;transition:width 0.3s;"></div>
      </div>
      <small class="text-muted" id="bulkProgressDetail"></small>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="imageTable">
        <thead class="table-light">
          <tr>
            <th style="width:60px;padding-left:16px;">Preview</th>
            <th>File Name</th>
            <th>Folder</th>
            <th>Type</th>
            <th>Size</th>
            <th style="width:140px;" class="text-end pe-3">Actions</th>
          </tr>
        </thead>
        <tbody id="imageListBody"></tbody>
      </table>
    </div>
    <div id="loadingImages" class="text-center py-5">
      <div class="spinner-border text-primary" role="status" style="width:2.5rem;height:2.5rem;"></div>
      <p class="mt-2 text-muted mb-0">Loading images...</p>
    </div>
    <div id="noImages" class="text-center py-5" style="display:none;">
      <i class="fas fa-image fa-3x text-muted mb-3 d-block"></i>
      <p class="text-muted mb-0">No images found</p>
    </div>
  </div>
</div>

<div class="modal fade" id="previewModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h6 class="modal-title" id="previewTitle">Image Preview</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center p-3">
        <img id="previewImg" src="" style="max-width:100%;max-height:65vh;object-fit:contain;border-radius:8px;">
        <div class="mt-2">
          <small class="text-muted" id="previewInfo"></small>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button class="btn btn-success btn-sm" id="previewGalleryAddBtn" onclick="addToGallery(currentPreviewPath)"><i class="fas fa-plus-circle me-1"></i>Add to Gallery</button>
        <button class="btn btn-outline-warning btn-sm" id="previewGalleryRemoveBtn" onclick="removeFromGallery(currentPreviewPath)"><i class="fas fa-times-circle me-1"></i>Remove from Gallery</button>
        <button class="btn btn-warning btn-sm" id="previewOptimizeBtn"><i class="fas fa-bolt me-1"></i>Optimize</button>
        <button class="btn btn-danger btn-sm" id="previewDeleteBtn"><i class="fas fa-trash me-1"></i>Delete</button>
        <a class="btn btn-outline-secondary btn-sm" id="previewDownloadBtn" href="" download><i class="fas fa-download me-1"></i>Download</a>
      </div>
    </div>
  </div>
</div>

<style>
#imageTable tbody tr { transition: background 0.15s; }
#imageTable tbody tr:hover { background: rgba(78,115,223,0.04); }
#imageTable .img-preview {
  width: 44px; height: 44px;
  object-fit: cover;
  border-radius: 6px;
  cursor: pointer;
  border: 1px solid rgba(0,0,0,0.08);
  transition: transform 0.15s;
}
#imageTable .img-preview:hover { transform: scale(1.15); }
#imageTable .file-name {
  font-weight: 500;
  font-size: 0.875rem;
  color: var(--sc-text, #333);
}
#imageTable .folder-path {
  font-size: 0.78rem;
  color: #888;
}
.type-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.3px;
}
.type-badge.optimized { background: #d4edda; color: #155724; }
.type-badge.unoptimized { background: #fff3cd; color: #856404; }
.type-badge.svg-type { background: #e2e3f1; color: #383d6e; }
.action-btn {
  width: 30px; height: 30px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  border: 1px solid transparent;
  background: transparent;
  cursor: pointer;
  transition: all 0.15s;
  font-size: 0.8rem;
  padding: 0;
}
.action-btn:hover { border-color: rgba(0,0,0,0.15); }
.action-btn.optimize-btn { color: #f6c23e; }
.action-btn.optimize-btn:hover { background: #fff8e1; }
.action-btn.delete-btn { color: #e74a3b; }
.action-btn.delete-btn:hover { background: #fce4ec; }
.action-btn.preview-btn { color: #4e73df; }
.action-btn.preview-btn:hover { background: #e8eaf6; }
.action-btn.gallery-btn { color: #1cc88a; }
.action-btn.gallery-btn:hover { background: #e6f9f1; }
.action-btn.gallery-remove-btn { color: #e67e22; }
.action-btn.gallery-remove-btn:hover { background: #fef5e7; }
</style>

<script>
var allImages = [];
var currentPreviewPath = '';
var csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '<?php echo csrf_token(); ?>';

function loadImages() {
  document.getElementById('loadingImages').style.display = 'block';
  document.getElementById('imageListBody').innerHTML = '';
  document.getElementById('noImages').style.display = 'none';

  fetch('/api/images?action=list')
    .then(function(r) { return r.json(); })
    .then(function(d) {
      document.getElementById('loadingImages').style.display = 'none';
      if (!d.success) {
        document.getElementById('noImages').style.display = 'block';
        return;
      }
      allImages = d.data.images;
      document.getElementById('statTotal').textContent = d.data.total;
      document.getElementById('statSize').textContent = d.data.total_size_human;
      document.getElementById('statOptimized').textContent = d.data.optimized;
      document.getElementById('statUnoptimized').textContent = d.data.unoptimized;

      var folders = {};
      allImages.forEach(function(img) { folders[img.dir] = true; });
      var filterFolder = document.getElementById('filterFolder');
      var currentVal = filterFolder.value;
      filterFolder.innerHTML = '<option value="">All Folders</option>';
      Object.keys(folders).sort().forEach(function(f) {
        var opt = document.createElement('option');
        opt.value = f;
        opt.textContent = f;
        if (f === currentVal) opt.selected = true;
        filterFolder.appendChild(opt);
      });

      renderImages();
    });
}

function getFilteredImages() {
  var folder = document.getElementById('filterFolder').value;
  var type = document.getElementById('filterType').value;
  return allImages.filter(function(img) {
    if (folder && img.dir !== folder) return false;
    if (type === 'unoptimized' && (img.ext === 'webp' || img.ext === 'svg')) return false;
    if (type === 'webp' && img.ext !== 'webp') return false;
    return true;
  });
}

function renderImages() {
  var filtered = getFilteredImages();
  if (filtered.length === 0) {
    document.getElementById('noImages').style.display = 'block';
    document.getElementById('imageListBody').innerHTML = '';
    return;
  }
  document.getElementById('noImages').style.display = 'none';

  var html = '';
  filtered.forEach(function(img) {
    var isOptimized = img.ext === 'webp';
    var isSvg = img.ext === 'svg';
    var badgeClass = isOptimized ? 'optimized' : (isSvg ? 'svg-type' : 'unoptimized');
    var badgeText = isOptimized ? 'WEBP' : img.ext.toUpperCase();
    var canOptimize = !isOptimized && !isSvg;

    var isInGallery = img.dir === 'uploads/gallery';
    var galleryBtn = '';
    if (isInGallery) {
      galleryBtn = '<button class="action-btn gallery-remove-btn" onclick="removeFromGallery(\'' + img.path + '\')" title="Remove from Gallery"><i class="fas fa-times-circle"></i></button>';
    } else {
      galleryBtn = '<button class="action-btn gallery-btn" onclick="addToGallery(\'' + img.path + '\')" title="Add to Gallery"><i class="fas fa-plus-circle"></i></button>';
    }

    html += '<tr>'
      + '<td style="padding-left:16px;">'
      + '<img class="img-preview" src="' + img.url + '" alt="' + img.name + '" loading="lazy" onclick="previewImage(\'' + img.path + '\')">'
      + '</td>'
      + '<td><span class="file-name">' + img.name + '</span>' + (isInGallery ? ' <span class="badge bg-success" style="font-size:0.6rem;">Gallery</span>' : '') + '</td>'
      + '<td><span class="folder-path">' + img.dir + '</span></td>'
      + '<td><span class="type-badge ' + badgeClass + '">' + badgeText + '</span></td>'
      + '<td><small>' + img.size_human + '</small></td>'
      + '<td class="text-end pe-3">'
      + '<button class="action-btn preview-btn" onclick="previewImage(\'' + img.path + '\')" title="Preview"><i class="fas fa-eye"></i></button>'
      + galleryBtn
      + (canOptimize ? '<button class="action-btn optimize-btn" onclick="optimizeSingle(\'' + img.path + '\')" title="Optimize to WebP"><i class="fas fa-bolt"></i></button>' : '')
      + '<button class="action-btn delete-btn" onclick="deleteImage(\'' + img.path + '\')" title="Delete"><i class="fas fa-trash"></i></button>'
      + '</td></tr>';
  });
  document.getElementById('imageListBody').innerHTML = html;
}

function previewImage(path) {
  var img = allImages.find(function(i) { return i.path === path; });
  if (!img) return;
  currentPreviewPath = path;
  document.getElementById('previewTitle').textContent = img.name;
  document.getElementById('previewImg').src = img.url;
  document.getElementById('previewInfo').textContent = img.ext.toUpperCase() + ' · ' + img.size_human + ' · ' + img.dir;
  document.getElementById('previewDownloadBtn').href = img.url;
  var optBtn = document.getElementById('previewOptimizeBtn');
  optBtn.style.display = (img.ext !== 'webp' && img.ext !== 'svg') ? 'inline-block' : 'none';
  var isInGallery = img.dir === 'uploads/gallery';
  document.getElementById('previewGalleryAddBtn').style.display = isInGallery ? 'none' : 'inline-block';
  document.getElementById('previewGalleryRemoveBtn').style.display = isInGallery ? 'inline-block' : 'none';
  new bootstrap.Modal(document.getElementById('previewModal')).show();
}

document.getElementById('filterFolder').addEventListener('change', renderImages);
document.getElementById('filterType').addEventListener('change', renderImages);

function optimizeSingle(path) {
  var img = allImages.find(function(i) { return i.path === path; });
  if (!img) return;

  Swal.fire({
    title: 'Optimize Image?',
    html: '<b>' + img.name + '</b> (' + img.size_human + ')<br>Convert to WebP format to reduce file size.',
    icon: 'question',
    input: 'range',
    inputLabel: 'Quality',
    inputAttributes: { min: 50, max: 100, step: 5 },
    inputValue: 80,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-bolt me-1"></i>Optimize',
    confirmButtonColor: '#f6c23e',
  }).then(function(result) {
    if (!result.isConfirmed) return;
    var quality = parseInt(result.value) || 80;
    toastr.info('Optimizing ' + img.name + '...');

    fetch('/api/images', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'optimize', path: path, quality: quality, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      if (d.success) {
        var msg = 'Saved ' + d.saved_human + ' (' + d.saved_percent + '%) — ' + d.original_size_human + ' → ' + d.new_size_human;
        if (d.replaced_in && d.replaced_in.length > 0) {
          msg += '<br><small>Links updated in: ' + d.replaced_in.join(', ') + '</small>';
        }
        toastr.success(msg, '', {timeOut: 6000, extendedTimeOut: 3000, enableHtml: true});
        bootstrap.Modal.getInstance(document.getElementById('previewModal'))?.hide();
        loadImages();
      } else {
        toastr.error(d.error || d.message || 'Optimization failed');
      }
    });
  });
}

function deleteImage(path) {
  Swal.fire({
    title: 'Delete Image?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#e74a3b',
  }).then(function(result) {
    if (!result.isConfirmed) return;
    fetch('/api/images', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'delete', path: path, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      if (d.success) {
        toastr.success('Image deleted');
        bootstrap.Modal.getInstance(document.getElementById('previewModal'))?.hide();
        loadImages();
      } else {
        toastr.error(d.message || 'Delete failed');
      }
    });
  });
}

document.getElementById('previewOptimizeBtn').addEventListener('click', function() {
  optimizeSingle(currentPreviewPath);
});

document.getElementById('previewDeleteBtn').addEventListener('click', function() {
  deleteImage(currentPreviewPath);
});

function uploadImage(input) {
  if (!input.files || !input.files[0]) return;
  var file = input.files[0];
  var validTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
  if (validTypes.indexOf(file.type) === -1) {
    toastr.error('Invalid image type. Allowed: PNG, JPG, GIF, WebP, SVG');
    input.value = '';
    return;
  }

  Swal.fire({
    title: 'Upload Image',
    html: '<p>File: <b>' + file.name + '</b> (' + (file.size / 1024).toFixed(1) + ' KB)</p>'
      + '<div class="mb-2"><label class="form-label small">Upload to folder:</label>'
      + '<select class="form-select form-select-sm" id="uploadFolder">'
      + '<option value="uploads/gallery">uploads/gallery (Gallery)</option>'
      + '<option value="uploads">uploads</option>'
      + '<option value="assets/images">assets/images</option>'
      + '</select></div>',
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-upload me-1"></i>Upload',
    confirmButtonColor: '#4e73df',
    preConfirm: function() {
      return document.getElementById('uploadFolder').value;
    }
  }).then(function(result) {
    if (!result.isConfirmed) { input.value = ''; return; }
    var folder = result.value;
    var formData = new FormData();
    formData.append('action', 'upload');
    formData.append('image', file);
    formData.append('target_folder', folder);
    formData.append('csrf_token', csrfToken);

    toastr.info('Uploading ' + file.name + '...');
    fetch('/api/images', { method: 'POST', body: formData })
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.success) {
        toastr.success(d.message || 'Image uploaded!');
        loadImages();
      } else {
        toastr.error(d.message || 'Upload failed');
      }
    })
    .catch(function() { toastr.error('Upload failed'); });
    input.value = '';
  });
}

function addToGallery(path) {
  var img = allImages.find(function(i) { return i.path === path; });
  var name = img ? img.name : path.split('/').pop();
  Swal.fire({
    title: 'Add to Gallery?',
    html: 'Copy <b>' + name + '</b> to the public Gallery.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-plus-circle me-1"></i>Add to Gallery',
    confirmButtonColor: '#1cc88a',
  }).then(function(result) {
    if (!result.isConfirmed) return;
    fetch('/api/images', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'add-to-gallery', path: path, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      if (d.success) {
        toastr.success(d.message || 'Added to gallery!');
        bootstrap.Modal.getInstance(document.getElementById('previewModal'))?.hide();
        loadImages();
      } else {
        toastr.error(d.message || 'Failed');
      }
    });
  });
}

function removeFromGallery(path) {
  var img = allImages.find(function(i) { return i.path === path; });
  var name = img ? img.name : path.split('/').pop();
  Swal.fire({
    title: 'Remove from Gallery?',
    html: 'Remove <b>' + name + '</b> from the public Gallery. The file will be deleted from the gallery folder.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-times-circle me-1"></i>Remove',
    confirmButtonColor: '#e67e22',
  }).then(function(result) {
    if (!result.isConfirmed) return;
    fetch('/api/images', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({action: 'remove-from-gallery', path: path, csrf_token: csrfToken})
    }).then(function(r) { return r.json(); }).then(function(d) {
      if (d.success) {
        toastr.success(d.message || 'Removed from gallery');
        bootstrap.Modal.getInstance(document.getElementById('previewModal'))?.hide();
        loadImages();
      } else {
        toastr.error(d.message || 'Failed');
      }
    });
  });
}

document.getElementById('optimizeAllBtn').addEventListener('click', function() {
  var paths = allImages
    .filter(function(img) { return img.ext !== 'webp' && img.ext !== 'svg'; })
    .map(function(img) { return img.path; });
  if (paths.length === 0) {
    toastr.info('All images are already optimized!');
    return;
  }
  Swal.fire({
    title: 'Optimize All?',
    html: 'Convert <b>' + paths.length + '</b> image(s) to WebP format.',
    icon: 'question',
    input: 'range',
    inputLabel: 'Quality',
    inputAttributes: { min: 50, max: 100, step: 5 },
    inputValue: 80,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-magic me-1"></i>Optimize All',
    confirmButtonColor: '#1cc88a',
  }).then(function(result) {
    if (!result.isConfirmed) return;
    runBulkOptimize(paths, parseInt(result.value) || 80);
  });
});

document.getElementById('fixLinksBtn').addEventListener('click', function() {
  var btn = this;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Scanning...';
  fetch('/api/images', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({action: 'fix-links', csrf_token: csrfToken})
  }).then(function(r) { return r.json(); }).then(function(d) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-link me-1"></i>Fix Links';
    if (d.success) {
      if (d.data && d.data.fixed > 0) {
        toastr.success('Fixed ' + d.data.fixed + ' broken link(s) in: ' + d.data.files.join(', '), '', {timeOut: 6000});
      } else {
        toastr.info('No broken links found. Everything is up to date.');
      }
    } else {
      toastr.error(d.message || 'Failed to scan links');
    }
  }).catch(function() {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-link me-1"></i>Fix Links';
  });
});

async function runBulkOptimize(paths, quality) {
  quality = quality || 80;
  var progDiv = document.getElementById('bulkProgress');
  var progBar = document.getElementById('bulkProgressBar');
  var progPct = document.getElementById('bulkProgressPct');
  var progLabel = document.getElementById('bulkProgressLabel');
  var progDetail = document.getElementById('bulkProgressDetail');

  progDiv.style.display = 'block';
  progBar.style.width = '0%';
  progPct.textContent = '0%';
  progLabel.textContent = 'Optimizing ' + paths.length + ' image(s)...';

  var totalSaved = 0;
  var done = 0;
  var failed = 0;
  var allReplacedFiles = {};

  for (var i = 0; i < paths.length; i++) {
    var imgName = paths[i].split('/').pop();
    progDetail.textContent = (i + 1) + '/' + paths.length + ' — ' + imgName;

    try {
      var res = await fetch('/api/images', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'optimize', path: paths[i], quality: quality, csrf_token: csrfToken})
      });
      var d = await res.json();
      if (d.success) {
        totalSaved += d.saved;
        done++;
        if (d.replaced_in && d.replaced_in.length > 0) {
          d.replaced_in.forEach(function(f) { allReplacedFiles[f] = true; });
        }
      } else {
        failed++;
      }
    } catch(e) { failed++; }

    var pct = Math.round(((i + 1) / paths.length) * 100);
    progBar.style.width = pct + '%';
    progPct.textContent = pct + '%';
  }

  var savedStr = totalSaved > 0 ? (totalSaved > 1048576 ? (totalSaved / 1048576).toFixed(2) + ' MB' : (totalSaved / 1024).toFixed(1) + ' KB') : '0 KB';
  var replacedList = Object.keys(allReplacedFiles);
  var replaceNote = replacedList.length > 0 ? ' · Links updated in ' + replacedList.length + ' file(s)' : '';
  progLabel.textContent = 'Done! ' + done + ' optimized, ' + failed + ' failed. Saved ' + savedStr + replaceNote;
  progBar.classList.remove('bg-success');
  progBar.classList.add(failed > 0 ? 'bg-warning' : 'bg-success');

  if (failed > 0) {
    toastr.warning(done + ' images optimized, ' + failed + ' failed');
  } else {
    var successMsg = 'All ' + done + ' images optimized! Saved ' + savedStr;
    if (replacedList.length > 0) successMsg += '. Links updated in: ' + replacedList.join(', ');
    toastr.success(successMsg, '', {timeOut: 8000});
  }

  loadImages();
}

loadImages();
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
