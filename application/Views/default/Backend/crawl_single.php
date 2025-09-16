<?php
// --- Cấu hình DB ---
function connectDB() {
    $DB_HOST    = 'localhost';
    $DB_NAME    = 'u134300833_otakusic';
    $DB_USER    = 'u134300833_otakusic';
    $DB_PASS    = 'Otakusic@2025';
    $DB_CHARSET = 'utf8';
    
    // $DB_HOST    = '89.116.229.187';
    // $DB_NAME    = 'srv8_otak_otakusic';
    // $DB_USER    = 'srv8_otak';
    // $DB_PASS    = 'StrongPass@2025';
    // $DB_CHARSET = 'utf8';

    try {
        $pdo = new PDO(
            "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=$DB_CHARSET",
            $DB_USER,
            $DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $pdo->exec("SET NAMES $DB_CHARSET");
        return $pdo;
    } catch (PDOException $e) {
        die("Kết nối DB thất bại: " . $e->getMessage());
    }
}

$pdo = connectDB();

function safeExecute($stmt, $params) {
    global $pdo;
    try {
        return $stmt->execute($params);
    } catch (PDOException $e) {
        if ($e->getCode() == 2006 || strpos($e->getMessage(), 'server has gone away') !== false) {
            $pdo = connectDB();
            $stmt = $pdo->prepare($stmt->queryString);
            return $stmt->execute($params);
        }
        throw $e;
    }
}

$log = '';
$newChapters = [];
$totalChap = 0;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['slug'])) {
    $origSlug = trim($_GET['slug']);
    if (!$origSlug) {
        die("❌ Slug không hợp lệ.");
    }

    $cleanSlug = preg_replace('/[^a-zA-Z0-9_-]/', '', $origSlug);

    $detailJson = @file_get_contents("https://otruyenapi.com/v1/api/truyen-tranh/" . rawurlencode($origSlug));
    $data = $detailJson ? json_decode($detailJson, true) : null;
    $detail = $data['data']['item'] ?? null;
    if (!$detail) die("❌ Không tìm thấy truyện với slug này.");

    $chk = $pdo->prepare("SELECT 1 FROM otakusic_manga WHERE slug = ? LIMIT 1");
    safeExecute($chk, [$cleanSlug]);
    $isNew = !$chk->fetchColumn();

    $baseDir = 'public/uploads/manga/';
    $dbThumb = '';

    if ($isNew) {
        // Tạo thư mục
        if (!is_dir($baseDir)) mkdir($baseDir, 0777, true);
        $slugDir = "{$baseDir}/{$cleanSlug}";
        if (!is_dir($slugDir)) mkdir($slugDir, 0777, true);

        // Lấy ảnh từ thumb_url
        $thumbUrl = $detail['thumb_url'] ?? '';
        $ext = pathinfo($thumbUrl, PATHINFO_EXTENSION) ?: 'jpg';

        $enc = implode('/', array_map('rawurlencode', explode('/', $thumbUrl)));
        $fullUrl = "https://otruyenapi.com/uploads/comics/{$enc}";
        $imgData = @file_get_contents($fullUrl);

        if ($imgData !== false) {
            $saveName = "thumb.{$ext}";
            file_put_contents("{$slugDir}/{$saveName}", $imgData);
            $log .= "📥 Đã tải poster cho $origSlug → {$cleanSlug}/{$saveName}\n";
            $dbThumb = $saveName;
        } else {
            $log .= "⚠ Không tải được ảnh từ $fullUrl\n";
        }
    }

    $stmtManga = $pdo->prepare("INSERT INTO otakusic_manga
        (id, name, origin_name, slug, content, status, finish, thumb_url,
         categories, slug_categories, author, latest_chapter, latest_chapter_link,
         updated_at, updated_by, updated_role, created_at, created_by, created_role)
        VALUES
        (:id, :name, :origin_name, :slug, :content, :status, :finish, :thumb,
         :categories, :slug_categories, :author, :latest_chapter, :latest_chapter_link,
         :updated_at, :updated_by, :updated_role, :created_at, :created_by, :created_role)
        ON DUPLICATE KEY UPDATE
        name=:name, origin_name=:origin_name, status=:status, finish=:finish,
        categories=:categories, slug_categories=:slug_categories,
        slug=:slug, latest_chapter=:latest_chapter, latest_chapter_link=:latest_chapter_link,
        updated_at=:updated_at, updated_by=:updated_by, updated_role=:updated_role,
        created_at=:created_at, created_by=:created_by, created_role=:created_role");

    $latestChapterName = '';
    $latestChapterLink = '';
    
    if (!empty($detail['chapters'][0]['server_data']) && is_array($detail['chapters'][0]['server_data'])) {
        $last = end($detail['chapters'][0]['server_data']);
        $latestChapterName = $last['chapter_name'] ?? '';
        $latestChapterLink = $last['chapter_api_data'] ?? '';
    }


    safeExecute($stmtManga, [
        ':id' => $detail['_id'],
        ':name' => $detail['name'],
        ':origin_name' => is_array($detail['origin_name']) ? implode(', ', $detail['origin_name']) : ($detail['origin_name'] ?? ''),
        ':slug' => $cleanSlug,
        ':content' => str_replace('TruyenQQ', 'Otakusic', strip_tags($detail['content'] ?? '')),
        ':status' => 'active',
        ':finish' => $detail['status'] ?? '',
        ':thumb' => 'thumb.jpg',
        ':categories' => implode(', ', array_column($detail['category'] ?? [], 'name')),
        ':slug_categories' => implode(', ', array_column($detail['category'] ?? [], 'slug')),
        ':author' => !empty($detail['author']) ? implode(', ', $detail['author']) : 'Đang cập nhật',
        ':latest_chapter' => $latestChapterName,
        ':latest_chapter_link' => $latestChapterLink,
        ':created_at' => date('Y-m-d H:i:s', strtotime($detail['updatedAt'] ?? 'now')),
        ':created_by' => 4,
        ':created_role' => 'admin',
        ':updated_at' => date('Y-m-d H:i:s', strtotime($detail['updatedAt'] ?? 'now')),
        ':updated_by' => 4,
        ':updated_role' => 'admin',
    ]);

    $stmtChap = $pdo->prepare("INSERT IGNORE INTO otakusic_chapters
        (manga_id, manga_slug, chapter_name, chapter_title, api_url, server_name,
         chapter_slug, created_at, updated_at)
        VALUES
        (:manga_id, :manga_slug, :chapter_name, :chapter_title, :api_url, :server_name,
         :chapter_slug, :created_at, :updated_at)");

    $q = $pdo->prepare("SELECT api_url FROM otakusic_chapters WHERE manga_slug = ?");
    safeExecute($q, [$cleanSlug]);
    $existingApiUrls = array_map('trim', $q->fetchAll(PDO::FETCH_COLUMN));

    foreach ($detail['chapters'] ?? [] as $sv) {
        $srv = $sv['server_name'] ?? '';
        foreach ($sv['server_data'] as $c) {
            $apiUrl = trim($c['chapter_api_data'] ?? '');
            if (!$apiUrl || in_array($apiUrl, $existingApiUrls, true)) continue;

            $chapterSlug = strtolower(trim(str_replace('.', '-', $c['chapter_name'] ?? '')));
            $chapterName = $chapterSlug;

            safeExecute($stmtChap, [
                ':manga_id' => $detail['_id'],
                ':manga_slug' => $cleanSlug,
                ':chapter_name' => $chapterName,
                ':chapter_title' => $c['chapter_title'] ?? '',
                ':api_url' => $apiUrl,
                ':server_name' => $srv,
                ':chapter_slug' => $chapterSlug,
                ':created_at' => date('Y-m-d H:i:s'),
                ':updated_at' => date('Y-m-d H:i:s')
            ]);

            $existingApiUrls[] = $apiUrl;
            $newChapters[] = $detail['name'] . ' - ' . ($c['chapter_title'] ?? $chapterSlug);
            $totalChap++;
        }
    }

    $log = ($isNew ? "✅ Thêm truyện mới: " : "🔄 Cập nhật truyện: ") . $detail['name'] . " ($cleanSlug)\n";
    $log .= "📦 Chapter mới: $totalChap\n";
    if ($newChapters) {
        $log .= "📖 Danh sách chương mới:\n" . implode("\n", $newChapters);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Crawl Manga theo Slug</title>
</head>
<body style="font-family:sans-serif; padding:20px;">
  <h2>Crawl Manga theo Slug</h2>
  <form method="GET">
    <label>Nhập slug truyện:
      <input type="text" name="slug" value="<?= htmlspecialchars($_GET['slug'] ?? '') ?>" required />
    </label>
    <button type="submit">🚀 Crawl theo Slug</button>
  </form>
  <?php if ($log): ?>
    <h3>Kết quả:</h3>
    <pre style="background:#f4f4f4;padding:10px;"> <?= htmlspecialchars($log) ?> </pre>
  <?php endif; ?>
</body>
</html>
