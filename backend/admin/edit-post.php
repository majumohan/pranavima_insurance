<?php
/**
 * Pranavima Insurance Broking
 * Add & Edit Blog Post Editor Portal
 */

require_once 'auth.php';
require_once '../config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$post = null;
$error = '';
$success = '';

// Default values for new posts
$title = '';
$slug = '';
$excerpt = '';
$content = '';
$category_name = 'Health Insurance';
$category_slug = 'health-insurance';
$author_name = 'Pranavima Team';
$published_date = date('Y-m-d');
$read_time = 5;
$is_popular = 0;
$status = 'published';
$meta_title = '';
$meta_description = '';
$meta_keywords = '';
$featured_image = 'assets/images/articles/hub-health.jpg';
$csrf_token = (string) ($_SESSION['csrf_token'] ?? '');

function isSafeRelativeImagePath(string $path): bool
{
    if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
        return false;
    }
    return (bool) preg_match('#^assets/[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp|gif)$#i', $path);
}

// If editing, load post from DB
if ($id > 0 && $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $post = $stmt->fetch();

        if ($post) {
            $title = $post['title'];
            $slug = $post['slug'];
            $excerpt = $post['excerpt'];
            $content = $post['content'];
            $category_name = $post['category_name'];
            $category_slug = $post['category_slug'];
            $author_name = $post['author_name'];
            $published_date = $post['published_date'];
            $read_time = $post['read_time'];
            $is_popular = $post['is_popular'];
            $status = $post['status'];
            $meta_title = $post['meta_title'];
            $meta_description = $post['meta_description'];
            $meta_keywords = $post['meta_keywords'];
            $featured_image = $post['featured_image'];
        } else {
            header("Location: dashboard.php?status=error");
            exit();
        }
    } catch (PDOException $e) {
        $error = 'Failed to load post: ' . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf_token, $postedToken)) {
        $error = 'Invalid session token. Please refresh and try again.';
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $slug = trim((string) ($_POST['slug'] ?? ''));
    $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $category_name = trim((string) ($_POST['category_name'] ?? 'Health Insurance'));
    $category_slug = trim((string) ($_POST['category_slug'] ?? 'health-insurance'));
    $author_name = trim((string) ($_POST['author_name'] ?? 'Pranavima Team'));
    $published_date = trim((string) ($_POST['published_date'] ?? date('Y-m-d')));
    $read_time = max(1, min(60, (int) ($_POST['read_time'] ?? 5)));
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    $status = (($_POST['status'] ?? 'published') === 'draft') ? 'draft' : 'published';
    $meta_title = trim((string) ($_POST['meta_title'] ?? ''));
    $meta_description = trim((string) ($_POST['meta_description'] ?? ''));
    $meta_keywords = trim((string) ($_POST['meta_keywords'] ?? ''));

    // Simple Slug generation if empty
    if ($slug === '') {
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9\-]+/', '-', $title));
        $slug = trim($slug, '-');
    } else {
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9\-]+/', '-', $slug));
        $slug = trim($slug, '-');
    }

    // Auto-generate meta title if empty
    if ($meta_title === '') {
        $meta_title = $title . ' | Pranavima';
    }
    // Auto-generate meta description if empty
    if ($meta_description === '') {
        $meta_description = substr(strip_tags($excerpt), 0, 160);
    }

    // Process file upload if provided
    if ($error === '' && isset($_FILES['featured_image_file']) && $_FILES['featured_image_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['featured_image_file']['tmp_name'];
        $fileName = (string) $_FILES['featured_image_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $fileSize = (int) ($_FILES['featured_image_file']['size'] ?? 0);

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $imageInfo = @getimagesize($fileTmpPath);

        if ($fileSize > 5 * 1024 * 1024) {
            $error = 'Image file must be smaller than 5 MB.';
        } elseif (!in_array($fileExtension, $allowedExtensions, true) || $imageInfo === false) {
            $error = 'Invalid image file. Allowed: ' . implode(', ', $allowedExtensions);
        } else {
            $uploadFileDir = __DIR__ . '/../../assets/images/articles/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            $newFileName = bin2hex(random_bytes(8)) . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $featured_image = 'assets/images/articles/' . $newFileName;
            } else {
                $error = 'There was an error moving the uploaded featured image.';
            }
        }
    } elseif ($error === '' && isset($_POST['featured_image_path']) && trim((string) $_POST['featured_image_path']) !== '') {
        $candidatePath = trim((string) $_POST['featured_image_path']);
        if (isSafeRelativeImagePath($candidatePath)) {
            $featured_image = $candidatePath;
        } else {
            $error = 'Image path must be a valid relative path inside assets/ (e.g. assets/images/articles/hub-health.jpg).';
        }
    }

    if ($error === '' && ($title === '' || $slug === '' || $content === '')) {
        $error = 'Title, Slug and Article Content are required fields.';
    }

    if (empty($error) && $pdo) {
        try {
            if ($id > 0) {
                // UPDATE query
                $stmt = $pdo->prepare("
                    UPDATE blogs SET 
                        title = :title,
                        slug = :slug,
                        excerpt = :excerpt,
                        content = :content,
                        category_name = :category_name,
                        category_slug = :category_slug,
                        featured_image = :featured_image,
                        author_name = :author_name,
                        published_date = :published_date,
                        read_time = :read_time,
                        meta_title = :meta_title,
                        meta_description = :meta_description,
                        meta_keywords = :meta_keywords,
                        is_popular = :is_popular,
                        status = :status
                    WHERE id = :id
                ");
                $stmt->execute([
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'category_name' => $category_name,
                    'category_slug' => $category_slug,
                    'featured_image' => $featured_image,
                    'author_name' => $author_name,
                    'published_date' => $published_date,
                    'read_time' => $read_time,
                    'meta_title' => $meta_title,
                    'meta_description' => $meta_description,
                    'meta_keywords' => $meta_keywords,
                    'is_popular' => $is_popular,
                    'status' => $status,
                    'id' => $id
                ]);
            } else {
                // INSERT query
                $stmt = $pdo->prepare("
                    INSERT INTO blogs (
                        title, slug, excerpt, content, category_name, category_slug, 
                        featured_image, author_name, published_date, read_time, 
                        meta_title, meta_description, meta_keywords, is_popular, status
                    ) VALUES (
                        :title, :slug, :excerpt, :content, :category_name, :category_slug, 
                        :featured_image, :author_name, :published_date, :read_time, 
                        :meta_title, :meta_description, :meta_keywords, :is_popular, :status
                    )
                ");
                $stmt->execute([
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'category_name' => $category_name,
                    'category_slug' => $category_slug,
                    'featured_image' => $featured_image,
                    'author_name' => $author_name,
                    'published_date' => $published_date,
                    'read_time' => $read_time,
                    'meta_title' => $meta_title,
                    'meta_description' => $meta_description,
                    'meta_keywords' => $meta_keywords,
                    'is_popular' => $is_popular,
                    'status' => $status
                ]);
            }

            header("Location: dashboard.php?status=saved");
            exit();
        } catch (PDOException $e) {
            error_log('[Pranavima Admin Edit Post] ' . $e->getMessage());
            if ($e->getCode() === '23000') {
                $error = 'An article with that URL slug already exists. Please choose a unique slug.';
            } else {
                $error = 'Unable to save post right now. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($id > 0) ? 'Edit Post' : 'Add New Post'; ?> | Pranavima Admin</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #0f4ce6;
            --primary-light: rgba(15, 76, 230, 0.08);
            --primary-dark: #061a52;
            --bg-light: #f5f8ff;
            --white: #ffffff;
            --dark: #10245c;
            --border: #e2e8f0;
            --text-dark: #1a202c;
            --text-muted: #718096;
            --success: #48bb78;
            --danger: #f56565;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-light);
            color: var(--dark);
            min-height: 100vh;
        }

        /* --- Header Navigation --- */
        header {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            width: 90%;
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
        }

        .logo {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-dark);
            text-decoration: none;
        }

        .logo span { color: var(--primary); }

        .btn-action {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(15, 76, 230, 0.2);
        }

        .btn-primary:hover {
            background: #1c5bff;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--white);
            border: 1px solid var(--border);
            color: var(--primary-dark);
        }

        .btn-secondary:hover {
            background: #fafbfe;
        }

        /* --- Editor Page Container --- */
        main {
            width: 90%;
            max-width: 1200px;
            margin: 40px auto 80px auto;
        }

        .editor-grid {
            display: grid;
            grid-template-columns: 1.4fr 0.6fr;
            gap: 30px;
            align-items: flex-start;
        }

        @media(max-width: 992px) {
            .editor-grid {
                grid-template-columns: 1fr;
            }
        }

        .editor-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 36px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .editor-card h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-dark);
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            background: #fafbfe;
            color: var(--text-dark);
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary);
            background: var(--white);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        /* Rich description box */
        .content-editor {
            min-height: 380px !important;
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
        }

        /* Checkbox slider styling */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            user-select: none;
            cursor: pointer;
        }

        .checkbox-group input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        /* Image preview card */
        .preview-box {
            width: 100%;
            height: 180px;
            border-radius: 12px;
            border: 1px dashed var(--border);
            background: #fafbfe;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: 10px;
            position: relative;
        }

        .preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .preview-box .placeholder-text {
            color: var(--text-muted);
            font-size: 13px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .error-banner {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            color: var(--danger);
            padding: 16px 20px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Quick hints */
        .help-text {
            font-size: 11.5px;
            color: var(--text-muted);
            margin-top: 4px;
            display: block;
        }
    </style>
</head>
<body>

    <header>
        <div class="header-container">
            <a href="dashboard.php" class="logo">Pranavima<span>.</span></a>
            <div style="display:flex; gap:12px;">
                <a href="dashboard.php" class="btn-action btn-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </header>

    <main>
        <?php if (!empty($error)): ?>
            <div class="error-banner">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" action="edit-post.php<?php echo ($id > 0) ? '?id='.$id : ''; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <div class="editor-grid">
                
                <!-- Left Main Content Column -->
                <div>
                    <div class="editor-card">
                        <h2><i class="fa-regular fa-edit"></i> Article Contents</h2>
                        
                        <div class="form-group">
                            <label for="title">Article Title</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Why Family Protection Matters" value="<?php echo htmlspecialchars($title); ?>" required>
                            <span class="help-text">Write an engaging, SEO-friendly title.</span>
                        </div>

                        <div class="form-group">
                            <label for="slug">URL Slug</label>
                            <input type="text" id="slug" name="slug" class="form-control" placeholder="why-family-protection-matters" value="<?php echo htmlspecialchars($slug); ?>" required>
                            <span class="help-text">Unique URL part. Auto-generated from title but customizable. Only lowercase, numbers, and hyphens.</span>
                        </div>

                        <div class="form-group">
                            <label for="excerpt">Article Excerpt (Brief Summary)</label>
                            <textarea id="excerpt" name="excerpt" class="form-control" placeholder="Write a short summary (1-2 sentences) of the post to display on the blog listing page." required><?php echo htmlspecialchars($excerpt); ?></textarea>
                            <span class="help-text">Shows on the main cards list feed. Good for SEO!</span>
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label for="content">Full Article Content (HTML Allowed)</label>
                            <textarea id="content" name="content" class="form-control content-editor" placeholder="<p>Write your detailed article body here...</p> <h3>Use h3 tags for headings</h3> <div class='highlight-box'>Add quotes or callout boxes here.</div>" required><?php echo htmlspecialchars($content); ?></textarea>
                            <span class="help-text">You can use standard HTML tags like &lt;p&gt;, &lt;h3&gt;, &lt;strong&gt;, &lt;ul&gt;, &lt;li&gt;, and &lt;div class="highlight-box"&gt;...&lt;/div&gt; to format beautifully.</span>
                        </div>
                    </div>

                    <div class="editor-card">
                        <h2><i class="fa-solid fa-search"></i> Search Engine Optimization (SEO) Metadata</h2>
                        
                        <div class="form-group">
                            <label for="meta_title">Meta Title Tag</label>
                            <input type="text" id="meta_title" name="meta_title" class="form-control" placeholder="Dynamic Article Title | Pranavima" value="<?php echo htmlspecialchars($meta_title); ?>">
                            <span class="help-text">Appears in search engine header and browser tab (keep within 60 chars).</span>
                        </div>

                        <div class="form-group">
                            <label for="meta_description">Meta Description Tag</label>
                            <textarea id="meta_description" name="meta_description" class="form-control" placeholder="Search engine snippet preview..." style="min-height:80px;"><?php echo htmlspecialchars($meta_description); ?></textarea>
                            <span class="help-text">Summary indexed by search engines. Highly critical for CTR (keep within 160 chars).</span>
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label for="meta_keywords">Meta Keywords</label>
                            <input type="text" id="meta_keywords" name="meta_keywords" class="form-control" placeholder="family security, medical insurance, health plans" value="<?php echo htmlspecialchars($meta_keywords); ?>">
                            <span class="help-text">Comma-separated target keywords.</span>
                        </div>
                    </div>
                </div>

                <!-- Right Settings Sidebar Column -->
                <div>
                    <div class="editor-card">
                        <h2><i class="fa-solid fa-cog"></i> Page Configurations</h2>

                        <div class="form-group">
                            <label for="status">Publication Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="published" <?php echo ($status === 'published') ? 'selected' : ''; ?>>Published</option>
                                <option value="draft" <?php echo ($status === 'draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="category_name">Category Name</label>
                            <select id="category_name" name="category_name" class="form-control" onchange="updateCategorySlug()">
                                <option value="Health Insurance" <?php echo ($category_name === 'Health Insurance') ? 'selected' : ''; ?>>Health Insurance</option>
                                <option value="Motor Insurance" <?php echo ($category_name === 'Motor Insurance') ? 'selected' : ''; ?>>Motor Insurance</option>
                                <option value="Life Insurance" <?php echo ($category_name === 'Life Insurance') ? 'selected' : ''; ?>>Life Insurance</option>
                                <option value="Travel Insurance" <?php echo ($category_name === 'Travel Insurance') ? 'selected' : ''; ?>>Travel Insurance</option>
                                <option value="Home Insurance" <?php echo ($category_name === 'Home Insurance') ? 'selected' : ''; ?>>Home Insurance</option>
                                <option value="Business Insurance" <?php echo ($category_name === 'Business Insurance') ? 'selected' : ''; ?>>Business Insurance</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="category_slug">Category URL Slug</label>
                            <input type="text" id="category_slug" name="category_slug" class="form-control" value="<?php echo htmlspecialchars($category_slug); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="published_date">Published Date</label>
                            <input type="date" id="published_date" name="published_date" class="form-control" value="<?php echo htmlspecialchars($published_date); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="read_time">Read Time (minutes)</label>
                            <input type="number" id="read_time" name="read_time" class="form-control" min="1" max="60" value="<?php echo $read_time; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="author_name">Author Name</label>
                            <input type="text" id="author_name" name="author_name" class="form-control" value="<?php echo htmlspecialchars($author_name); ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label class="checkbox-group">
                                <input type="checkbox" name="is_popular" <?php echo ($is_popular == 1) ? 'checked' : ''; ?>>
                                <span>Show in Popular list widget</span>
                            </label>
                        </div>
                    </div>

                    <div class="editor-card">
                        <h2><i class="fa-regular fa-image"></i> Featured Asset Image</h2>
                        
                        <div class="form-group">
                            <label>Upload New File</label>
                            <input type="file" name="featured_image_file" class="form-control" accept="image/*" onchange="previewUploadImage(this)">
                            <span class="help-text">Recommended size: 800x600 pixels. (JPG, WebP or PNG).</span>
                        </div>

                        <div class="form-group">
                            <label for="featured_image_path">Or select/type relative path</label>
                            <input type="text" id="featured_image_path" name="featured_image_path" class="form-control" placeholder="assets/images/articles/hub-health.jpg" value="<?php echo htmlspecialchars($featured_image); ?>" oninput="previewPathImage(this.value)">
                        </div>

                        <div class="form-group" style="margin-bottom:0;">
                            <label>Asset Image Preview</label>
                            <div class="preview-box" id="imagePreviewBox">
                                <?php if (!empty($featured_image)): ?>
                                    <img src="../../<?php echo htmlspecialchars($featured_image); ?>" alt="Preview">
                                <?php else: ?>
                                    <div class="placeholder-text">
                                        <i class="fa-regular fa-image" style="font-size: 24px;"></i>
                                        <span>No image selected</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-action btn-primary" style="width:100%; padding:14px; font-size:15px; justify-content:center;">
                        <i class="fa-regular fa-floppy-disk"></i> Save Post & Publish
                    </button>
                </div>

            </div>
        </form>
    </main>

    <!-- JS Helper script for Slug Generation & Preview -->
    <script>
        // Slug generation
        const titleInput = document.getElementById('title');
        const slugInput = document.getElementById('slug');

        titleInput.addEventListener('input', function() {
            <?php if ($id === 0): ?> // Only auto-generate for new posts
            let slug = titleInput.value.toLowerCase();
            slug = slug.replace(/[^a-z0-9\s-]/g, ''); // remove invalid chars
            slug = slug.replace(/\s+/g, '-'); // replace spaces with hyphens
            slug = slug.replace(/-+/g, '-'); // collapse duplicate hyphens
            slug = slug.trim();
            slugInput.value = slug;
            <?php endif; ?>
        });

        // Category slug updater
        function updateCategorySlug() {
            const categorySelect = document.getElementById('category_name');
            const categorySlugInput = document.getElementById('category_slug');
            
            const categoryMapping = {
                'Health Insurance': 'health-insurance',
                'Motor Insurance': 'motor-insurance',
                'Life Insurance': 'life-insurance',
                'Travel Insurance': 'travel-insurance',
                'Home Insurance': 'home-insurance',
                'Business Insurance': 'business-insurance'
            };

            categorySlugInput.value = categoryMapping[categorySelect.value] || '';
        }

        // Preview Path Image helper
        function previewPathImage(path) {
            const previewBox = document.getElementById('imagePreviewBox');
            const trimmed = path.trim();
            if (trimmed !== "" && /^assets\/[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp|gif)$/i.test(trimmed) && !trimmed.includes("..")) {
                const img = document.createElement('img');
                img.src = '../../' + trimmed;
                img.alt = 'Preview';
                img.onerror = function() {
                    this.onerror = null;
                    this.src = '../../assets/images/articles/hub-health.jpg';
                };
                previewBox.innerHTML = '';
                previewBox.appendChild(img);
            } else {
                previewBox.innerHTML = `
                    <div class="placeholder-text">
                        <i class="fa-regular fa-image" style="font-size: 24px;"></i>
                        <span>No image selected</span>
                    </div>
                `;
            }
        }

        // Preview Uploaded Image
        function previewUploadImage(input) {
            const previewBox = document.getElementById('imagePreviewBox');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewBox.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
