<?php
global $db, $auth;
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'public_list') {
    $posts = $db->where('blog_posts', 'status', 'published');
    $posts = $db->orderBy($posts, 'created_at', 'desc');
    $categories = $db->getAll('blog_categories');
    $catMap = [];
    foreach ($categories as $c) { $catMap[$c['id']] = $c; }

    $catFilter = $_GET['category'] ?? '';
    $search = $_GET['q'] ?? '';
    $tag = $_GET['tag'] ?? '';

    if ($catFilter) {
        $posts = array_values(array_filter($posts, fn($p) => ($p['category_id'] ?? '') === $catFilter));
    }
    if ($tag) {
        $tagLower = mb_strtolower(trim($tag));
        $posts = array_values(array_filter($posts, function($p) use ($tagLower) {
            $tags = array_map('trim', array_map('mb_strtolower', explode(',', $p['tags'] ?? '')));
            return in_array($tagLower, $tags);
        }));
    }
    if ($search) {
        $q = mb_strtolower(trim($search));
        $posts = array_values(array_filter($posts, fn($p) =>
            str_contains(mb_strtolower($p['title'] ?? ''), $q) ||
            str_contains(mb_strtolower($p['excerpt'] ?? ''), $q) ||
            str_contains(mb_strtolower($p['tags'] ?? ''), $q)
        ));
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $result = $db->paginate($posts, $page, 9);

    foreach ($result['data'] as &$p) {
        $p['category'] = $catMap[$p['category_id'] ?? ''] ?? null;
        $p['content'] = '';
        $p['content_hi'] = '';
    }
    unset($p);

    echo json_encode(['success' => true, 'posts' => $result['data'], 'pagination' => [
        'total' => $result['total'], 'current_page' => $result['current_page'],
        'total_pages' => $result['total_pages'], 'has_prev' => $result['has_prev'], 'has_next' => $result['has_next']
    ], 'categories' => $categories]);
    exit;
}

if ($method === 'GET' && $action === 'public_post') {
    $slug = $_GET['slug'] ?? '';
    $allPosts = $db->where('blog_posts', 'status', 'published');
    $post = null;
    foreach ($allPosts as $p) {
        if (($p['slug'] ?? '') === $slug) { $post = $p; break; }
    }
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit;
    }
    $categories = $db->getAll('blog_categories');
    $catMap = [];
    foreach ($categories as $c) { $catMap[$c['id']] = $c; }
    $post['category'] = $catMap[$post['category_id'] ?? ''] ?? null;

    $recent = $db->where('blog_posts', 'status', 'published');
    $recent = $db->orderBy($recent, 'created_at', 'desc');
    $recent = array_filter($recent, fn($r) => $r['id'] !== $post['id']);
    $recent = array_slice(array_values($recent), 0, 5);
    foreach ($recent as &$r) { $r['content'] = ''; $r['content_hi'] = ''; }
    unset($r);

    $related = array_filter($db->where('blog_posts', 'status', 'published'), fn($r) =>
        $r['id'] !== $post['id'] && ($r['category_id'] ?? '') === ($post['category_id'] ?? '')
    );
    $related = array_slice(array_values($related), 0, 3);
    foreach ($related as &$r) { $r['content'] = ''; $r['content_hi'] = ''; $r['category'] = $catMap[$r['category_id'] ?? ''] ?? null; }
    unset($r);

    echo json_encode(['success' => true, 'post' => $post, 'recent' => $recent, 'related' => $related, 'categories' => $categories]);
    exit;
}

checkApiAuth();
if (($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($method === 'GET' && $action === 'list') {
    $posts = $db->getAll('blog_posts');
    $posts = $db->orderBy($posts, 'created_at', 'desc');
    $categories = $db->getAll('blog_categories');
    echo json_encode(['success' => true, 'posts' => $posts, 'categories' => $categories]);
    exit;
}

if ($method === 'GET' && $action === 'get') {
    $id = $_GET['id'] ?? '';
    $post = $db->getById('blog_posts', $id);
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit;
    }
    echo json_encode(['success' => true, 'post' => $post]);
    exit;
}

if ($method === 'GET' && $action === 'categories') {
    $categories = $db->getAll('blog_categories');
    echo json_encode(['success' => true, 'categories' => $categories]);
    exit;
}

if ($method === 'GET' && $action === 'validate_slug') {
    $slug = slugify(trim($_GET['slug'] ?? ''));
    $excludeId = $_GET['exclude_id'] ?? '';
    $available = true;
    if (empty($slug)) {
        echo json_encode(['success' => true, 'available' => false, 'slug' => '', 'message' => 'Slug cannot be empty']);
        exit;
    }
    $existing = $db->getAll('blog_posts');
    foreach ($existing as $ex) {
        if (($ex['slug'] ?? '') === $slug && ($ex['id'] ?? '') !== $excludeId) {
            $available = false;
            break;
        }
    }
    echo json_encode(['success' => true, 'available' => $available, 'slug' => $slug]);
    exit;
}

if (!verify_csrf()) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if ($method === 'POST' && $action === 'save_post') {
    $id = $_POST['id'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $titleHi = trim($_POST['title_hi'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $contentHi = $_POST['content_hi'] ?? '';
    $excerpt = trim($_POST['excerpt'] ?? '');
    $excerptHi = trim($_POST['excerpt_hi'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $tags = trim($_POST['tags'] ?? '');
    $seoTitle = trim($_POST['seo_title'] ?? '');
    $seoDescription = trim($_POST['seo_description'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $publishDate = trim($_POST['publish_date'] ?? '');
    $authorId = $_SESSION['user_id'] ?? '';

    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title is required']);
        exit;
    }

    $slug = slugify($slug ?: $title);
    if (empty($slug)) {
        $slug = 'post-' . substr(bin2hex(random_bytes(4)), 0, 8);
    }

    $existing = $db->getAll('blog_posts');
    $baseSlug = $slug;
    $counter = 1;
    $slugTaken = true;
    while ($slugTaken) {
        $slugTaken = false;
        foreach ($existing as $ex) {
            if (($ex['slug'] ?? '') === $slug && ($ex['id'] ?? '') !== $id) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
                $slugTaken = true;
                break;
            }
        }
    }

    $featuredImage = '';
    if (!empty($_FILES['featured_image']['tmp_name']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_DIR . '/blog/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $maxSize = 5 * 1024 * 1024;
        if ($_FILES['featured_image']['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'Image must be under 5MB']);
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid image format. Allowed: jpg, png, gif, webp']);
            exit;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['featured_image']['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type detected']);
            exit;
        }
        $fname = 'blog_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $uploadDir . $fname)) {
            $featuredImage = '/uploads/blog/' . $fname;
        }
    }

    $data = [
        'title' => $title,
        'slug' => $slug,
        'content' => $content,
        'excerpt' => $excerpt,
        'category_id' => $categoryId,
        'tags' => $tags,
        'seo_title' => $seoTitle,
        'seo_description' => $seoDescription,
        'status' => $status,
        'publish_date' => $publishDate ?: ($status === 'published' ? date('Y-m-d') : ''),
        'author_id' => $authorId,
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if ($id) {
        $existingPost = $db->getById('blog_posts', $id);
        if (!$existingPost) {
            echo json_encode(['success' => false, 'message' => 'Post not found']);
            exit;
        }
        $data['title_hi'] = isset($_POST['title_hi']) ? $titleHi : ($existingPost['title_hi'] ?? '');
        $data['content_hi'] = isset($_POST['content_hi']) ? $contentHi : ($existingPost['content_hi'] ?? '');
        $data['excerpt_hi'] = isset($_POST['excerpt_hi']) ? $excerptHi : ($existingPost['excerpt_hi'] ?? '');
        if ($featuredImage) {
            $data['featured_image'] = $featuredImage;
        } else {
            $data['featured_image'] = $existingPost['featured_image'] ?? '';
        }
        $db->update('blog_posts', $id, $data);
        $wasPublished = ($existingPost['status'] ?? '') !== 'published' && ($data['status'] ?? '') === 'published';
        if ($wasPublished) {
            ActivityLog::log('blog_post', 'Blog post published: "' . ($data['title'] ?? '') . '"', 'blog_post', $id);
        }
        echo json_encode(['success' => true, 'message' => 'Post updated successfully']);
    } else {
        $data['title_hi'] = $titleHi;
        $data['content_hi'] = $contentHi;
        $data['excerpt_hi'] = $excerptHi;
        if ($featuredImage) {
            $data['featured_image'] = $featuredImage;
        } else {
            $data['featured_image'] = '';
        }
        $db->insert('blog_posts', $data);
        $blogStatus = $data['status'] ?? 'draft';
        if ($blogStatus === 'published') {
            ActivityLog::log('blog_post', 'Blog post published: "' . ($data['title'] ?? '') . '"', 'blog_post', '');
        } else {
            ActivityLog::log('blog_post', 'Blog post saved as draft: "' . ($data['title'] ?? '') . '"', 'blog_post', '');
        }
        echo json_encode(['success' => true, 'message' => 'Post created successfully']);
    }
    exit;
}

if ($method === 'POST' && $action === 'delete_post') {
    $id = $_POST['id'] ?? '';
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID required']);
        exit;
    }
    $db->delete('blog_posts', $id);
    echo json_encode(['success' => true, 'message' => 'Post deleted']);
    exit;
}

if ($method === 'POST' && $action === 'save_category') {
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $nameHi = trim($_POST['name_hi'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Name is required']);
        exit;
    }
    if (empty($slug)) {
        $slug = slugify($name);
    }

    $data = [
        'name' => $name,
        'slug' => $slug,
        'description' => $description,
    ];

    if ($id) {
        $existingCat = $db->getById('blog_categories', $id);
        $data['name_hi'] = isset($_POST['name_hi']) ? $nameHi : ($existingCat['name_hi'] ?? '');
        $db->update('blog_categories', $id, $data);
        echo json_encode(['success' => true, 'message' => 'Category updated']);
    } else {
        $data['name_hi'] = $nameHi;
        $db->insert('blog_categories', $data);
        echo json_encode(['success' => true, 'message' => 'Category created']);
    }
    exit;
}

if ($method === 'POST' && $action === 'delete_category') {
    $id = $_POST['id'] ?? '';
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID required']);
        exit;
    }
    $postsInCat = $db->where('blog_posts', 'category_id', $id);
    if (!empty($postsInCat)) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete category with existing posts. Reassign posts first.']);
        exit;
    }
    $db->delete('blog_categories', $id);
    echo json_encode(['success' => true, 'message' => 'Category deleted']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
