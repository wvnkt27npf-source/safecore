<?php
global $lang, $db;
$pageTitle = 'Blog';
$pageDescription = 'Read the latest articles on industrial safety, training tips, career guidance, and industry news from SafeCore Safety Academy.';

$categories = $db->getAll('blog_categories');
$catMap = [];
foreach ($categories as $c) { $catMap[$c['id']] = $c; }

$allPublished = $db->where('blog_posts', 'status', 'published');
foreach ($allPublished as &$_bp) {
    $_bp['_sort_date'] = $_bp['publish_date'] ?: ($_bp['created_at'] ?? '');
}
unset($_bp);
$allPublished = $db->orderBy($allPublished, '_sort_date', 'desc');

$catFilter = $_GET['category'] ?? '';
$tagFilter = $_GET['tag'] ?? '';
$searchQuery = $_GET['q'] ?? '';

$posts = $allPublished;
if ($catFilter) {
    $posts = array_values(array_filter($posts, fn($p) => ($p['category_id'] ?? '') === $catFilter));
}
if ($tagFilter) {
    $tagLower = mb_strtolower(trim($tagFilter));
    $posts = array_values(array_filter($posts, function($p) use ($tagLower) {
        $tags = array_map('trim', array_map('mb_strtolower', explode(',', $p['tags'] ?? '')));
        return in_array($tagLower, $tags);
    }));
}
if ($searchQuery) {
    $q = mb_strtolower(trim($searchQuery));
    $posts = array_values(array_filter($posts, fn($p) =>
        str_contains(mb_strtolower($p['title'] ?? ''), $q) ||
        str_contains(mb_strtolower($p['excerpt'] ?? ''), $q)
    ));
}

$page = max(1, (int)($_GET['page'] ?? 1));
$paginated = $db->paginate($posts, $page, 9);
$paginatedPosts = $paginated['data'];

$isHindi = $lang->getCurrentLang() === 'hi';

$profiles = $db->getAll('profiles');
$authorMap = [];
foreach ($profiles as $p) { $authorMap[$p['user_id'] ?? ''] = $p['name'] ?? ''; }

$allTags = [];
foreach ($allPublished as $p) {
    $tags = array_filter(array_map('trim', explode(',', $p['tags'] ?? '')));
    foreach ($tags as $t) {
        $tl = mb_strtolower($t);
        if (!isset($allTags[$tl])) $allTags[$tl] = ['name' => $t, 'count' => 0];
        $allTags[$tl]['count']++;
    }
}
arsort($allTags);
$allTags = array_slice($allTags, 0, 20, true);

$recentPosts = array_slice($allPublished, 0, 5);

ob_start();
?>

<section class="py-5" style="min-height:60vh;">
  <div class="container">
    <div class="text-center mb-5">
      <h1 class="fw-bold"><?php echo $isHindi ? 'ब्लॉग' : 'Blog'; ?></h1>
      <p class="text-muted"><?php echo $isHindi ? 'नवीनतम लेख और सुरक्षा अपडेट' : 'Latest articles and safety updates'; ?></p>
    </div>

    <?php if ($searchQuery || $catFilter || $tagFilter): ?>
    <div class="mb-4">
      <span class="text-muted">
        <?php if ($searchQuery): ?>Showing results for "<strong><?php echo sanitize($searchQuery); ?></strong>"<?php endif; ?>
        <?php if ($catFilter && isset($catMap[$catFilter])): ?>Category: <strong><?php echo sanitize($isHindi ? ($catMap[$catFilter]['name_hi'] ?: $catMap[$catFilter]['name']) : $catMap[$catFilter]['name']); ?></strong><?php endif; ?>
        <?php if ($tagFilter): ?>Tag: <strong><?php echo sanitize($tagFilter); ?></strong><?php endif; ?>
      </span>
      <a href="/blog" class="btn btn-sm btn-outline-secondary ms-2">Clear filters</a>
    </div>
    <?php endif; ?>

    <div class="row">
      <div class="col-lg-8">
        <?php if (empty($paginatedPosts)): ?>
        <div class="text-center py-5">
          <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
          <h5 class="text-muted"><?php echo $isHindi ? 'कोई लेख नहीं मिला' : 'No articles found'; ?></h5>
        </div>
        <?php else: ?>
        <div class="row g-4">
          <?php foreach ($paginatedPosts as $post):
            $title = $isHindi ? ($post['title_hi'] ?: $post['title']) : $post['title'];
            $excerpt = $isHindi ? ($post['excerpt_hi'] ?: $post['excerpt']) : $post['excerpt'];
            $cat = $catMap[$post['category_id'] ?? ''] ?? null;
            $catName = $cat ? ($isHindi ? ($cat['name_hi'] ?: $cat['name']) : $cat['name']) : '';
            $date = date('M d, Y', strtotime($post['publish_date'] ?: ($post['created_at'] ?? 'now')));
            $authorName = $authorMap[$post['author_id'] ?? ''] ?? 'Admin';
          ?>
          <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 blog-card">
              <?php if (!empty($post['featured_image'])): ?>
              <a href="/blog/<?php echo sanitize($post['slug']); ?>">
                <img src="<?php echo sanitize($post['featured_image']); ?>" class="card-img-top" alt="<?php echo sanitize($title); ?>" style="height:200px;object-fit:cover;">
              </a>
              <?php else: ?>
              <a href="/blog/<?php echo sanitize($post['slug']); ?>">
                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:200px;">
                  <i class="fas fa-newspaper fa-3x text-muted"></i>
                </div>
              </a>
              <?php endif; ?>
              <div class="card-body d-flex flex-column">
                <?php if ($catName): ?>
                <a href="/blog?category=<?php echo sanitize($post['category_id']); ?>" class="badge bg-primary text-decoration-none mb-2" style="width:fit-content;"><?php echo sanitize($catName); ?></a>
                <?php endif; ?>
                <h5 class="card-title">
                  <a href="/blog/<?php echo sanitize($post['slug']); ?>" class="text-decoration-none text-dark"><?php echo sanitize($title); ?></a>
                </h5>
                <?php if ($excerpt): ?>
                <p class="card-text text-muted flex-grow-1"><?php echo sanitize(mb_substr($excerpt, 0, 150)); ?><?php echo mb_strlen($excerpt) > 150 ? '...' : ''; ?></p>
                <?php endif; ?>
                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                  <small class="text-muted"><i class="fas fa-user me-1"></i><?php echo sanitize($authorName); ?></small>
                  <small class="text-muted"><i class="fas fa-calendar me-1"></i><?php echo $date; ?></small>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if ($paginated['total_pages'] > 1): ?>
        <nav class="mt-5">
          <ul class="pagination justify-content-center">
            <?php if ($paginated['has_prev']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $catFilter ? '&category=' . urlencode($catFilter) : ''; ?><?php echo $tagFilter ? '&tag=' . urlencode($tagFilter) : ''; ?><?php echo $searchQuery ? '&q=' . urlencode($searchQuery) : ''; ?>">&laquo; Prev</a></li>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $paginated['total_pages']; $i++): ?>
            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?><?php echo $catFilter ? '&category=' . urlencode($catFilter) : ''; ?><?php echo $tagFilter ? '&tag=' . urlencode($tagFilter) : ''; ?><?php echo $searchQuery ? '&q=' . urlencode($searchQuery) : ''; ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
            <?php if ($paginated['has_next']): ?>
            <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $catFilter ? '&category=' . urlencode($catFilter) : ''; ?><?php echo $tagFilter ? '&tag=' . urlencode($tagFilter) : ''; ?><?php echo $searchQuery ? '&q=' . urlencode($searchQuery) : ''; ?>">Next &raquo;</a></li>
            <?php endif; ?>
          </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-search me-2"></i><?php echo $isHindi ? 'खोजें' : 'Search'; ?></h6>
            <form method="get" action="/blog">
              <div class="input-group">
                <input type="text" class="form-control" name="q" value="<?php echo sanitize($searchQuery); ?>" placeholder="<?php echo $isHindi ? 'लेख खोजें...' : 'Search articles...'; ?>">
                <button class="btn btn-sc-primary" type="submit"><i class="fas fa-search"></i></button>
              </div>
            </form>
          </div>
        </div>

        <?php if (!empty($categories)): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-folder me-2"></i><?php echo $isHindi ? 'श्रेणियां' : 'Categories'; ?></h6>
            <ul class="list-unstyled mb-0">
              <?php foreach ($categories as $cat):
                $catPosts = count(array_filter($allPublished, fn($p) => ($p['category_id'] ?? '') === $cat['id']));
                $catDispName = $isHindi ? ($cat['name_hi'] ?: $cat['name']) : $cat['name'];
              ?>
              <li class="mb-2">
                <a href="/blog?category=<?php echo sanitize($cat['id']); ?>" class="text-decoration-none d-flex justify-content-between align-items-center <?php echo $catFilter === $cat['id'] ? 'fw-bold text-primary' : 'text-dark'; ?>">
                  <span><?php echo sanitize($catDispName); ?></span>
                  <span class="badge bg-light text-dark"><?php echo $catPosts; ?></span>
                </a>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($recentPosts)): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-clock me-2"></i><?php echo $isHindi ? 'हाल के लेख' : 'Recent Posts'; ?></h6>
            <?php foreach ($recentPosts as $rp):
              $rpTitle = $isHindi ? ($rp['title_hi'] ?: $rp['title']) : $rp['title'];
            ?>
            <div class="d-flex mb-3">
              <?php if (!empty($rp['featured_image'])): ?>
              <img src="<?php echo sanitize($rp['featured_image']); ?>" alt="" style="width:60px;height:45px;object-fit:cover;border-radius:4px;" class="me-2 flex-shrink-0">
              <?php endif; ?>
              <div>
                <a href="/blog/<?php echo sanitize($rp['slug']); ?>" class="text-decoration-none text-dark fw-semibold" style="font-size:0.9rem;"><?php echo sanitize(mb_substr($rpTitle, 0, 60)); ?></a>
                <div><small class="text-muted"><?php echo date('M d, Y', strtotime($rp['created_at'] ?? 'now')); ?></small></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($allTags)): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-tags me-2"></i><?php echo $isHindi ? 'टैग' : 'Tags'; ?></h6>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($allTags as $tKey => $tData): ?>
              <a href="/blog?tag=<?php echo urlencode($tData['name']); ?>" class="badge bg-light text-dark text-decoration-none <?php echo mb_strtolower($tagFilter) === $tKey ? 'border border-primary' : ''; ?>"><?php echo sanitize($tData['name']); ?> (<?php echo $tData['count']; ?>)</a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<style>
.blog-card { transition: transform 0.2s, box-shadow 0.2s; }
.blog-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important; }
</style>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
