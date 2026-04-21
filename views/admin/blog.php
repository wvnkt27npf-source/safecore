<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$pageTitle = 'Blog Management';

ob_start();
?>

<style>
.blog-status-badge { font-size: 0.75rem; padding: 0.25em 0.6em; }
.blog-thumb { width: 60px; height: 40px; object-fit: cover; border-radius: 4px; }
.blog-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.8rem; }
.nav-tabs .nav-link.active { font-weight: 600; }
.slug-status { font-size: 0.8rem; margin-top: 0.25rem; }
.ql-editor { min-height: 250px; font-family: Poppins, sans-serif; font-size: 14px; }
.ql-toolbar.ql-snow { border-radius: 0.375rem 0.375rem 0 0 !important; }
.ql-container.ql-snow { border-radius: 0 0 0.375rem 0.375rem !important; }
</style>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-blog me-2"></i>Blog Management</h4>
</div>

<ul class="nav nav-tabs mb-4" id="blogTabs">
  <li class="nav-item">
    <a class="nav-link active" data-bs-toggle="tab" href="#postsTab">Posts</a>
  </li>
  <li class="nav-item">
    <a class="nav-link" data-bs-toggle="tab" href="#categoriesTab">Categories</a>
  </li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="postsTab">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div class="d-flex gap-2">
        <input type="text" class="form-control form-control-sm" id="postSearch" placeholder="Search posts..." style="width:220px;">
        <select class="form-select form-select-sm" id="postStatusFilter" style="width:140px;">
          <option value="">All Status</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
        </select>
      </div>
      <button class="btn btn-sc-primary btn-sm" onclick="openPostModal()">
        <i class="fas fa-plus me-1"></i>New Post
      </button>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Publish Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="postsTableBody">
              <tr><td colspan="6" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="categoriesTab">
    <div class="d-flex justify-content-end mb-3">
      <button class="btn btn-sc-primary btn-sm" onclick="openCatModal()">
        <i class="fas fa-plus me-1"></i>New Category
      </button>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Name</th>
                <th>Slug</th>
                <th>Posts</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="catTableBody">
              <tr><td colspan="4" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="postModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="postModalTitle">New Blog Post</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="postForm" enctype="multipart/form-data">
        <div class="modal-body" style="max-height:70vh;overflow-y:auto;">
          <input type="hidden" name="id" id="postId">
          <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
          <input type="hidden" name="content" id="postContentHidden">

          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label fw-semibold">Title *</label>
              <input type="text" class="form-control" name="title" id="postTitle" required oninput="autoSlug()">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Slug</label>
              <input type="text" class="form-control" name="slug" id="postSlug" placeholder="auto-generated">
              <div id="slugStatus" class="slug-status"></div>
            </div>
            <div class="col-md-12">
              <label class="form-label fw-semibold">Content *</label>
              <div id="quillEditor"></div>
            </div>
            <div class="col-md-12">
              <label class="form-label fw-semibold">Excerpt</label>
              <textarea class="form-control" name="excerpt" id="postExcerpt" rows="2" maxlength="300"></textarea>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Category</label>
              <select class="form-select" name="category_id" id="postCategory">
                <option value="">-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Tags</label>
              <input type="text" class="form-control" name="tags" id="postTags" placeholder="comma separated">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Status</label>
              <select class="form-select" name="status" id="postStatus">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Publish Date</label>
              <input type="date" class="form-control" name="publish_date" id="postPublishDate">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Featured Image</label>
              <input type="file" class="form-control" name="featured_image" id="postImage" accept="image/*">
              <div id="postImagePreview" class="mt-2" style="display:none;">
                <img src="" id="postImagePreviewImg" class="blog-thumb" style="width:120px;height:80px;">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">SEO Title</label>
              <input type="text" class="form-control" name="seo_title" id="postSeoTitle" maxlength="70">
              <small class="text-muted">Leave blank to use post title</small>
            </div>
            <div class="col-md-12">
              <label class="form-label fw-semibold">SEO Description</label>
              <textarea class="form-control" name="seo_description" id="postSeoDesc" rows="2" maxlength="160"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary" id="postSaveBtn">Save Post</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="catModalTitle">New Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="catForm">
        <div class="modal-body">
          <input type="hidden" name="id" id="catId">
          <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">Name *</label>
            <input type="text" class="form-control" name="name" id="catName" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Slug</label>
            <input type="text" class="form-control" name="slug" id="catSlug" placeholder="auto-generated">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Description</label>
            <textarea class="form-control" name="description" id="catDescription" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sc-primary">Save Category</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let allPosts = [], allCategories = [], catMap = {};
let quillEditor = null;
let slugValidateTimer = null;
const csrf = '<?php echo csrf_token(); ?>';

function initQuillEditor() {
  if (quillEditor) return;
  quillEditor = new Quill('#quillEditor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ 'header': [1, 2, 3, false] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'align': [] }],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        ['link', 'image', 'blockquote', 'code-block'],
        [{ 'color': [] }, { 'background': [] }],
        ['clean']
      ]
    },
    placeholder: 'Write your blog post content here...'
  });
}

function loadBlogData() {
  fetch('/api/blog?action=list', {headers:{'X-CSRF-TOKEN': csrf}})
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        allPosts = data.posts || [];
        allCategories = data.categories || [];
        catMap = {};
        allCategories.forEach(c => catMap[c.id] = c);
        renderPosts();
        renderCategories();
        populateCategorySelect();
      }
    });
}

function renderPosts() {
  const search = document.getElementById('postSearch').value.toLowerCase();
  const statusF = document.getElementById('postStatusFilter').value;
  let filtered = allPosts;
  if (search) filtered = filtered.filter(p => (p.title||'').toLowerCase().includes(search) || (p.tags||'').toLowerCase().includes(search));
  if (statusF) filtered = filtered.filter(p => p.status === statusF);

  const tbody = document.getElementById('postsTableBody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No blog posts found</td></tr>';
    return;
  }
  tbody.innerHTML = filtered.map(p => {
    const cat = catMap[p.category_id] || {};
    const statusBadge = p.status === 'published'
      ? '<span class="badge bg-success blog-status-badge">Published</span>'
      : '<span class="badge bg-warning blog-status-badge">Draft</span>';
    const img = p.featured_image
      ? `<img src="${p.featured_image}" class="blog-thumb" alt="">`
      : '<div class="blog-thumb bg-light d-flex align-items-center justify-content-center"><i class="fas fa-image text-muted"></i></div>';
    const date = p.publish_date || (p.created_at || '').substring(0, 10);
    return `<tr>
      <td>${img}</td>
      <td><strong>${escHtml(p.title)}</strong></td>
      <td><span class="badge bg-light text-dark">${escHtml(cat.name || '-')}</span></td>
      <td>${statusBadge}</td>
      <td><small>${date}</small></td>
      <td class="blog-actions">
        <button class="btn btn-outline-primary btn-sm" onclick="editPost('${p.id}')" title="Edit"><i class="fas fa-edit"></i></button>
        ${p.status === 'published' ? `<a href="/blog/${p.slug}" target="_blank" class="btn btn-outline-info btn-sm" title="View"><i class="fas fa-eye"></i></a>` : ''}
        <button class="btn btn-outline-danger btn-sm" onclick="deletePost('${p.id}')" title="Delete"><i class="fas fa-trash"></i></button>
      </td>
    </tr>`;
  }).join('');
}

function renderCategories() {
  const tbody = document.getElementById('catTableBody');
  if (!allCategories.length) {
    tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">No categories found</td></tr>';
    return;
  }
  tbody.innerHTML = allCategories.map(c => {
    const postCount = allPosts.filter(p => p.category_id === c.id).length;
    return `<tr>
      <td><strong>${escHtml(c.name)}</strong></td>
      <td><code>${escHtml(c.slug)}</code></td>
      <td><span class="badge bg-secondary">${postCount}</span></td>
      <td class="blog-actions">
        <button class="btn btn-outline-primary btn-sm" onclick="editCat('${c.id}')" title="Edit"><i class="fas fa-edit"></i></button>
        <button class="btn btn-outline-danger btn-sm" onclick="deleteCat('${c.id}')" title="Delete"><i class="fas fa-trash"></i></button>
      </td>
    </tr>`;
  }).join('');
}

function populateCategorySelect() {
  const sel = document.getElementById('postCategory');
  sel.innerHTML = '<option value="">-- Select --</option>' + allCategories.map(c => `<option value="${c.id}">${escHtml(c.name)}</option>`).join('');
}

function autoSlug() {
  const title = document.getElementById('postTitle').value;
  const slugField = document.getElementById('postSlug');
  if (!slugField.dataset.manual) {
    slugField.value = title.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/[\s]+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
    validateSlug();
  }
}

function validateSlug() {
  clearTimeout(slugValidateTimer);
  const slug = document.getElementById('postSlug').value.trim();
  const postId = document.getElementById('postId').value;
  const statusEl = document.getElementById('slugStatus');
  if (!slug) { statusEl.innerHTML = ''; return; }
  slugValidateTimer = setTimeout(() => {
    fetch(`/api/blog?action=validate_slug&slug=${encodeURIComponent(slug)}&exclude_id=${postId}`, {headers:{'X-CSRF-TOKEN': csrf}})
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          if (data.available) {
            statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>Slug available</span>';
          } else {
            statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>Slug already taken</span>';
          }
        }
      });
  }, 500);
}

function openPostModal(post) {
  document.getElementById('postForm').reset();
  document.getElementById('postId').value = '';
  document.getElementById('postSlug').dataset.manual = '';
  document.getElementById('postImagePreview').style.display = 'none';
  document.getElementById('slugStatus').innerHTML = '';
  document.getElementById('postModalTitle').textContent = 'New Blog Post';
  document.getElementById('postPublishDate').value = new Date().toISOString().split('T')[0];

  if (quillEditor) quillEditor.root.innerHTML = '';

  if (post) {
    document.getElementById('postModalTitle').textContent = 'Edit Blog Post';
    document.getElementById('postId').value = post.id;
    document.getElementById('postTitle').value = post.title || '';
    document.getElementById('postSlug').value = post.slug || '';
    document.getElementById('postSlug').dataset.manual = '1';
    document.getElementById('postExcerpt').value = post.excerpt || '';
    document.getElementById('postCategory').value = post.category_id || '';
    document.getElementById('postTags').value = post.tags || '';
    document.getElementById('postStatus').value = post.status || 'draft';
    document.getElementById('postPublishDate').value = post.publish_date || (post.created_at || '').substring(0, 10);
    document.getElementById('postSeoTitle').value = post.seo_title || '';
    document.getElementById('postSeoDesc').value = post.seo_description || '';
    if (post.featured_image) {
      document.getElementById('postImagePreview').style.display = 'block';
      document.getElementById('postImagePreviewImg').src = post.featured_image;
    }
    if (quillEditor) quillEditor.root.innerHTML = post.content || '';
  }

  const modal = new bootstrap.Modal(document.getElementById('postModal'));
  modal.show();

  document.getElementById('postModal').addEventListener('shown.bs.modal', function handler() {
    if (!quillEditor) initQuillEditor();
    if (post && quillEditor) {
      quillEditor.root.innerHTML = post.content || '';
    }
    this.removeEventListener('shown.bs.modal', handler);
  });
}

function editPost(id) {
  fetch(`/api/blog?action=get&id=${id}`, {headers:{'X-CSRF-TOKEN': csrf}})
    .then(r => r.json())
    .then(data => {
      if (data.success) openPostModal(data.post);
      else toastr.error(data.message);
    });
}

function deletePost(id) {
  Swal.fire({title:'Delete Post?',text:'This cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#d33',confirmButtonText:'Delete'}).then(r => {
    if (r.isConfirmed) {
      const fd = new FormData();
      fd.append('id', id);
      fd.append('csrf_token', csrf);
      fetch('/api/blog?action=delete_post', {method:'POST', body: fd})
        .then(r => r.json())
        .then(data => { if (data.success) { toastr.success(data.message); loadBlogData(); } else toastr.error(data.message); });
    }
  });
}

document.getElementById('postForm').addEventListener('submit', function(e) {
  e.preventDefault();
  if (quillEditor) {
    document.getElementById('postContentHidden').value = quillEditor.root.innerHTML;
  }

  const fd = new FormData(this);
  const btn = document.getElementById('postSaveBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
  fetch('/api/blog?action=save_post', {method:'POST', body: fd})
    .then(r => r.json())
    .then(data => {
      btn.disabled = false; btn.innerHTML = 'Save Post';
      if (data.success) {
        toastr.success(data.message);
        bootstrap.Modal.getInstance(document.getElementById('postModal')).hide();
        loadBlogData();
      } else toastr.error(data.message);
    })
    .catch(() => { btn.disabled = false; btn.innerHTML = 'Save Post'; toastr.error('Error saving post'); });
});

function openCatModal(cat) {
  document.getElementById('catForm').reset();
  document.getElementById('catId').value = '';
  document.getElementById('catModalTitle').textContent = 'New Category';
  if (cat) {
    document.getElementById('catModalTitle').textContent = 'Edit Category';
    document.getElementById('catId').value = cat.id;
    document.getElementById('catName').value = cat.name || '';
    document.getElementById('catSlug').value = cat.slug || '';
    document.getElementById('catDescription').value = cat.description || '';
  }
  new bootstrap.Modal(document.getElementById('catModal')).show();
}

function editCat(id) {
  const cat = allCategories.find(c => c.id === id);
  if (cat) openCatModal(cat);
}

function deleteCat(id) {
  Swal.fire({title:'Delete Category?',text:'Posts in this category must be reassigned first.',icon:'warning',showCancelButton:true,confirmButtonColor:'#d33',confirmButtonText:'Delete'}).then(r => {
    if (r.isConfirmed) {
      const fd = new FormData();
      fd.append('id', id);
      fd.append('csrf_token', csrf);
      fetch('/api/blog?action=delete_category', {method:'POST', body: fd})
        .then(r => r.json())
        .then(data => { if (data.success) { toastr.success(data.message); loadBlogData(); } else toastr.error(data.message); });
    }
  });
}

document.getElementById('catForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fetch('/api/blog?action=save_category', {method:'POST', body: fd})
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        toastr.success(data.message);
        bootstrap.Modal.getInstance(document.getElementById('catModal')).hide();
        loadBlogData();
      } else toastr.error(data.message);
    });
});

document.getElementById('postSearch').addEventListener('input', renderPosts);
document.getElementById('postStatusFilter').addEventListener('change', renderPosts);
document.getElementById('postSlug').addEventListener('input', function() { this.dataset.manual = '1'; validateSlug(); });

function escHtml(s) { const d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }

document.addEventListener('DOMContentLoaded', function() {
  loadBlogData();
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
