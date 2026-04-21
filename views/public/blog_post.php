<?php
global $lang, $db;

$slug = $routeParams['slug'] ?? '';
$allPosts = $db->where('blog_posts', 'status', 'published');
$post = null;
foreach ($allPosts as $p) {
    if (($p['slug'] ?? '') === $slug) { $post = $p; break; }
}

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Post Not Found';
    ob_start();
    echo '<section class="py-5 text-center" style="min-height:50vh;"><div class="container"><h2>Post Not Found</h2><p class="text-muted">The blog post you are looking for does not exist.</p><a href="/blog" class="btn btn-sc-primary mt-3">Back to Blog</a></div></section>';
    $content = ob_get_clean();
    include BASE_PATH . '/views/layouts/public.php';
    return;
}

$isHindi = $lang->getCurrentLang() === 'hi';
$title = $isHindi ? ($post['title_hi'] ?: $post['title']) : $post['title'];
$postContent = $isHindi ? ($post['content_hi'] ?: $post['content']) : $post['content'];
$excerpt = $isHindi ? ($post['excerpt_hi'] ?: $post['excerpt']) : $post['excerpt'];

$pageTitle = $post['seo_title'] ?: $title;
$pageDescription = $post['seo_description'] ?: ($excerpt ?: mb_substr(strip_tags($postContent), 0, 160));
$pageOgType = 'article';
if (!empty($post['featured_image'])) {
    $pageImage = getBaseUrl() . $post['featured_image'];
}

$categories = $db->getAll('blog_categories');
$catMap = [];
foreach ($categories as $c) { $catMap[$c['id']] = $c; }
$postCat = $catMap[$post['category_id'] ?? ''] ?? null;

$profiles = $db->getAll('profiles');
$authorMap = [];
foreach ($profiles as $pr) { $authorMap[$pr['user_id'] ?? ''] = $pr; }
$author = $authorMap[$post['author_id'] ?? ''] ?? null;
$authorName = $author['name'] ?? 'Admin';

$allPublished = $db->orderBy($allPosts, 'created_at', 'desc');
$recentPosts = array_values(array_filter($allPublished, fn($r) => $r['id'] !== $post['id']));
$recentPosts = array_slice($recentPosts, 0, 5);

$relatedPosts = [];
if ($post['category_id']) {
    $relatedPosts = array_values(array_filter($allPublished, fn($r) =>
        $r['id'] !== $post['id'] && ($r['category_id'] ?? '') === $post['category_id']
    ));
    $relatedPosts = array_slice($relatedPosts, 0, 3);
}

$allTags = [];
foreach ($allPublished as $ap) {
    $tags = array_filter(array_map('trim', explode(',', $ap['tags'] ?? '')));
    foreach ($tags as $t) {
        $tl = mb_strtolower($t);
        if (!isset($allTags[$tl])) $allTags[$tl] = ['name' => $t, 'count' => 0];
        $allTags[$tl]['count']++;
    }
}
arsort($allTags);
$allTags = array_slice($allTags, 0, 20, true);

$displayDateRaw = $post['publish_date'] ?: ($post['created_at'] ?? 'now');
$postDate = date('M d, Y', strtotime($displayDateRaw));
$postDateISO = date('c', strtotime($displayDateRaw));
$updatedDateISO = date('c', strtotime($post['updated_at'] ?: $displayDateRaw));
$postTags = array_filter(array_map('trim', explode(',', $post['tags'] ?? '')));

ob_start();
?>

<article class="py-5">
  <div class="container">
    <div class="row">
      <div class="col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/"><?php echo $isHindi ? 'होम' : 'Home'; ?></a></li>
            <li class="breadcrumb-item"><a href="/blog"><?php echo $isHindi ? 'ब्लॉग' : 'Blog'; ?></a></li>
            <?php if ($postCat): ?>
            <li class="breadcrumb-item"><a href="/blog?category=<?php echo sanitize($postCat['id']); ?>"><?php echo sanitize($isHindi ? ($postCat['name_hi'] ?: $postCat['name']) : $postCat['name']); ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active"><?php echo sanitize(mb_substr($title, 0, 40)); ?></li>
          </ol>
        </nav>

        <?php if (!empty($post['featured_image'])): ?>
        <div class="mb-4 rounded overflow-hidden">
          <img src="<?php echo sanitize($post['featured_image']); ?>" alt="<?php echo sanitize($title); ?>" class="w-100" style="max-height:450px;object-fit:cover;">
        </div>
        <?php endif; ?>

        <?php if ($postCat): ?>
        <a href="/blog?category=<?php echo sanitize($postCat['id']); ?>" class="badge bg-primary text-decoration-none mb-3" style="display:inline-block;"><?php echo sanitize($isHindi ? ($postCat['name_hi'] ?: $postCat['name']) : $postCat['name']); ?></a>
        <?php endif; ?>

        <h1 class="fw-bold mb-3"><?php echo sanitize($title); ?></h1>

        <div class="d-flex align-items-center text-muted mb-4 flex-wrap gap-3">
          <span><i class="fas fa-user me-1"></i><?php echo sanitize($authorName); ?></span>
          <span><i class="fas fa-calendar me-1"></i><?php echo $postDate; ?></span>
          <?php
          $wordCount = str_word_count(strip_tags($postContent));
          $readTime = max(1, ceil($wordCount / 200));
          ?>
          <span><i class="fas fa-clock me-1"></i><?php echo $readTime; ?> min read</span>
        </div>

        <div class="blog-content mb-4">
          <?php echo strip_tags($postContent, '<p><br><h1><h2><h3><h4><h5><h6><ul><ol><li><a><strong><b><em><i><u><img><blockquote><pre><code><table><thead><tbody><tr><th><td><div><span><hr><figure><figcaption><sub><sup>'); ?>
        </div>

        <?php if (!empty($postTags)): ?>
        <div class="mb-4 pt-3 border-top">
          <strong class="me-2"><i class="fas fa-tags"></i> Tags:</strong>
          <?php foreach ($postTags as $tag): ?>
          <a href="/blog?tag=<?php echo urlencode($tag); ?>" class="badge bg-light text-dark text-decoration-none me-1"><?php echo sanitize($tag); ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($relatedPosts)): ?>
        <div class="mt-5 pt-4 border-top">
          <h4 class="fw-bold mb-4"><?php echo $isHindi ? 'संबंधित लेख' : 'Related Articles'; ?></h4>
          <div class="row g-4">
            <?php foreach ($relatedPosts as $rp):
              $rpTitle = $isHindi ? ($rp['title_hi'] ?: $rp['title']) : $rp['title'];
              $rpExcerpt = $isHindi ? ($rp['excerpt_hi'] ?: $rp['excerpt']) : $rp['excerpt'];
              $rpCat = $catMap[$rp['category_id'] ?? ''] ?? null;
            ?>
            <div class="col-md-4">
              <div class="card border-0 shadow-sm h-100">
                <?php if (!empty($rp['featured_image'])): ?>
                <img src="<?php echo sanitize($rp['featured_image']); ?>" class="card-img-top" alt="<?php echo sanitize($rpTitle); ?>" style="height:140px;object-fit:cover;">
                <?php endif; ?>
                <div class="card-body">
                  <h6><a href="/blog/<?php echo sanitize($rp['slug']); ?>" class="text-decoration-none text-dark"><?php echo sanitize($rpTitle); ?></a></h6>
                  <small class="text-muted"><?php echo date('M d, Y', strtotime($rp['created_at'] ?? 'now')); ?></small>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="col-lg-4">
        <?php if ($author): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body text-center">
            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-2" style="width:60px;height:60px;font-size:1.5rem;">
              <?php echo mb_strtoupper(mb_substr($authorName, 0, 1)); ?>
            </div>
            <h6 class="fw-bold"><?php echo sanitize($authorName); ?></h6>
            <small class="text-muted"><?php echo $isHindi ? 'लेखक' : 'Author'; ?></small>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($categories)): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-folder me-2"></i><?php echo $isHindi ? 'श्रेणियां' : 'Categories'; ?></h6>
            <ul class="list-unstyled mb-0">
              <?php foreach ($categories as $cat):
                $catPosts = count(array_filter($allPublished, fn($p) => ($p['category_id'] ?? '') === $cat['id']));
                if ($catPosts === 0) continue;
              ?>
              <li class="mb-2">
                <a href="/blog?category=<?php echo sanitize($cat['id']); ?>" class="text-decoration-none d-flex justify-content-between text-dark">
                  <span><?php echo sanitize($isHindi ? ($cat['name_hi'] ?: $cat['name']) : $cat['name']); ?></span>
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
              <?php foreach ($allTags as $tData): ?>
              <a href="/blog?tag=<?php echo urlencode($tData['name']); ?>" class="badge bg-light text-dark text-decoration-none"><?php echo sanitize($tData['name']); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</article>

<style>
.blog-content { line-height: 1.8; font-size: 1.05rem; }
.blog-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 1rem 0; }
.blog-content h2, .blog-content h3 { margin-top: 1.5rem; margin-bottom: 0.75rem; }
.blog-content p { margin-bottom: 1rem; }
.blog-content ul, .blog-content ol { margin-bottom: 1rem; padding-left: 1.5rem; }
.blog-content blockquote { border-left: 4px solid var(--sc-primary, #1a237e); padding: 1rem 1.5rem; margin: 1.5rem 0; background: rgba(0,0,0,0.03); border-radius: 0 8px 8px 0; }
</style>

<?php
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $title,
    'description' => $pageDescription,
    'author' => ['@type' => 'Person', 'name' => $authorName],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'SafeCore Safety Academy',
        'logo' => ['@type' => 'ImageObject', 'url' => getBaseUrl() . '/assets/icons/icon-512x512.png']
    ],
    'datePublished' => $postDateISO,
    'dateModified' => $updatedDateISO,
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => getBaseUrl() . '/blog/' . $post['slug']],
];
if (!empty($post['featured_image'])) {
    $jsonLd['image'] = getBaseUrl() . $post['featured_image'];
}
if (!empty($postTags)) {
    $jsonLd['keywords'] = implode(', ', $postTags);
}
?>
<script type="application/ld+json">
<?php echo json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/public.php';
