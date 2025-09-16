<?php
// --- Cấu hình DB ---
function connectDB() {
    // $DB_HOST    = '89.116.229.187';
    // $DB_NAME    = 'srv8_otak_otakusic';
    // $DB_USER    = 'srv8_otak';
    // $DB_PASS    = 'StrongPass@2025';
    // $DB_CHARSET = 'utf8';
    
    $DB_HOST    = 'localhost';
    $DB_NAME    = 'u134300833_otakusic';
    $DB_USER    = 'u134300833_otakusic';
    $DB_PASS    = 'Otakusic@2025';
    $DB_CHARSET = 'utf8';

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
$totalCrawled = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['json_data'])) {
    $jsonInput = trim($_POST['json_data']);
    $parsed = json_decode($jsonInput, true);

    if (!$parsed || empty($parsed['slugs']) || !is_array($parsed['slugs'])) {
        $log = "❌ JSON không hợp lệ hoặc thiếu danh sách slug.";
    } else {
        $slugs = $parsed['slugs'];
        
        // --- Danh sách slug sẽ bị loại bỏ ---
        $blockedSlugs = [
            'toi-chi-dinh-cham-soc-nguoi-cha-om-yeu-cua-minh-thoi-ma', 
            'dien-tuyet', 
            'khi-bi-nam-chinh-diu-dang-nhung-co-chap-am-anh',
            'van-phong-thu-ky',
            'ly-do-ma-ac-nu-ay-cam-kiem',
            'noi-doa-hong-vang-ua-tan',
            'la-nu-chinh-cua-truyen-nguoc-nhung-toi-rat-manh-me',
            'ban-cung-lop',
            'cuoc-hon-nhan-bi-bat-coc-xuyen-thoi-gian-cua-hoang-hau',
            'chuyen-cua-ho',
            'sa-mi-tai-sinh',
            'jujutsu-kaisen-modulo',
            'summer-pockets-mugyu-days-tsumugi-no-shima-sanpo',
            'ngai-ryan-cua-em',
            'con-roi-than-tuong',
            'sau-khi-trung-sinh-chi-gai-muon-cuop-lay-vi-hon-phu-cua-toi',
            'khong-gian-di-thuong-cua-luat-su-pham-thuong',
            'yeu-tinh-bong-toi-quyen-ru-mang-trai-tim-cua-mot-ong-chu-trung-nien',
            'tro-thanh-soc-nho-cua-ke-phan-dien',
            'hen-ho-voi-game-thu',
            'ban-ban-be-be',
            'song-sinh',
            'vo-trau',
            'su-tro-lai-cua-han-yeoreum',
            'nhung-dieu-chua-kip-hieu-trong-lan-dau-tien',
            'bao-ve-thanh-nu-gia-mao',
            'toi-mo-mot-cua-hang-do-hoa',
            'clb-bi-mat-cua-chung-ta',
            'chuyen-cua-hochien-binh-giam-can',
            'chu-cun-mong-chong',
            'chu-meo-than-tuong-dolly',
            'nguoi-chong-bi-danh-cap',
            'thuc-don-thanh-xuan',
            'bang-chung-ve-pham-gia',
            'i-love-amy',
            'cao-quy-va-phu-phiem',
            'ac-nu-doat-hon-gay-nao-loan',
            'nguoi-cha-xac-song',
            'muon-duoc-lua-doi',
            'ten-du-con-va-tieu-thu-giang-ho',
            'toi-khong-thich-the-loai-harem-nguoc',
            'review-tinh-yeu',
            'hon-phu-a-ta-biet-chang-ghet-ta',
            'loi-to-tinh-lan-thu-101',
            'luoi-guom-cong-to-su-tra-thu-cua-cuu-linh-danh-thue',
            'hay-hoi-han-bang-tat-ca-con-tim',
            'toi-la-than-hao-lam-tra-nam-cung-la-hop-ly',
            'cam-bay-diu-dang',
            'toi-se-cho-ban-biet-gia-tri-cua-ban',
            'ket-cuc-cua-cuoc-hon-nhan-hop-dong-cao-cap',
            'em-la-muon-van-tinh-tu-cua-anh',
            'mia-da-tro-lai',
            'mot-ngay-no-chi-gai-toi-qua-doi',
            'ke-xam-nhap-tot-bung',
            'tu-chan-bat-dau-tu-viec-trong-ra-yeu-toc-nu-de',
            'toi-bi-mac-ket-trong-bo-phim-truyen-hinh-cau-huyet...',
            'nu-de-ta-chi-yeu-minh-nuong-tu-thoi',
            'hau-gai',
            'amakunai-karera-no-nichijo-wa',
            'nhung-chuyen-toi-da-hoc-duoc-sau-cai-chet',
            'toan-cau-di-nang-bat-dau-thuc-tinh-than-loi-tu-tieu',
            'mau-nam-chinh-toan-dien',
            'loi-cau-hon-hoang-da',
            'toi-phai-mau-chong-ket-hon-vi-thoi-gian-co-han',
            'hades-va-persephone',
            'mon-khai-vi-mot-dem',
            'xin-hay-de-y-toi-jasmine',
            'khu-rung-hoang-da',
            'seasons-of-lovesome',
            'khi-nguoi-me-ke-tham-vong-lam-ba-chu-hau-cung',
            'be-ha-xin-hay-quen-toi-di',
            'hau-tuoc-maron',
            'cuoc-hon-nhan-bi-bat-coc-xuyen-thoi-gian-cua-hoang-hau',
            'dain-hoan-hao',
            'gap-ke-manh-se-manh-tu-vi-cua-ta-khong-gioi-han',
            'thuan-hoa-hoang-tu-cua-ke-thu',
        ]; // thay bằng các slug bạn không muốn crawl
        
        $slugs = array_filter($slugs, function($slug) use ($blockedSlugs) {
            return !in_array($slug, $blockedSlugs);
        });

        // Nếu muốn log các slug bị loại bỏ
        $removed = array_intersect($parsed['slugs'], $blockedSlugs);
        if ($removed) {
            $log .= "⚠ Những slug bị loại bỏ: " . implode(', ', $removed) . "\n";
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

        $stmtChap = $pdo->prepare("INSERT IGNORE INTO otakusic_chapters
            (manga_id, manga_slug, chapter_name, chapter_title, api_url, server_name,
             chapter_slug, created_at, updated_at)
            VALUES
            (:manga_id, :manga_slug, :chapter_name, :chapter_title, :api_url, :server_name,
             :chapter_slug, :created_at, :updated_at)");

        foreach ($slugs as $slug) {
            $cleanSlug = preg_replace('/[^a-zA-Z0-9_-]/', '', $slug);
            $log .= "\n🚀 Đang xử lý: $cleanSlug\n";
        
            $chk = $pdo->prepare("SELECT 1 FROM otakusic_manga WHERE slug = ? LIMIT 1");
            safeExecute($chk, [$cleanSlug]);
            $isNew = !$chk->fetchColumn();
        
            $detailJson = @file_get_contents("https://otruyenapi.com/v1/api/truyen-tranh/" . rawurlencode($slug));
            $data = $detailJson ? json_decode($detailJson, true) : null;
            $detail = $data['data']['item'] ?? null;
        
            if (!$detail) {
                $log .= "❌ Không tìm thấy truyện.\n";
                continue;
            }
        
            $baseDir = 'public/uploads/manga/';
            $dbThumb = '';
        
            if ($isNew) {
                if (!is_dir($baseDir)) {
                    mkdir($baseDir, 0777, true);
                }
                $slugDir = "{$baseDir}/{$cleanSlug}";
                if (!is_dir($slugDir)) {
                    mkdir($slugDir, 0777, true);
                }
        
                $thumbUrl = $detail['thumb_url'] ?? '';
                $ext = pathinfo(parse_url($thumbUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $enc = implode('/', array_map('rawurlencode', explode('/', $thumbUrl)));
                $fullUrl = "https://otruyenapi.com/uploads/comics/{$enc}";
                $imgData = @file_get_contents($fullUrl);
        
                if ($imgData !== false) {
                    $saveName = "thumb.{$ext}";
                    file_put_contents("{$slugDir}/{$saveName}", $imgData);
                    $log .= "📥 Đã tải poster cho $slug → {$cleanSlug}/{$saveName}\n";
                    $dbThumb = $saveName;
                } else {
                    $log .= "⚠ Không tải được ảnh từ $fullUrl\n";
                }
            }
        
            $allChaps = [];
            foreach ($detail['chapters'] ?? [] as $server) {
                foreach ($server['server_data'] as $chap) {
                    $allChaps[] = $chap;
                }
            }
        
            usort($allChaps, fn($a, $b) => floatval($a['chapter_name']) <=> floatval($b['chapter_name']));
            $last = end($allChaps);
            $latestChapterName = $last['chapter_name'] ?? '';
            $latestChapterLink = $last['chapter_api_data'] ?? '';
        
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
                ':created_at' => date('Y-m-d H:i:s'),
                ':created_by' => 4,
                ':created_role' => 'admin',
                ':updated_at' => date('Y-m-d H:i:s'),
                ':updated_by' => 4,
                ':updated_role' => 'admin',
            ]);
        
            // 🔍 Lấy danh sách chương đã có để kiểm tra trùng
            $q = $pdo->prepare("SELECT api_url FROM otakusic_chapters WHERE manga_slug = ?");
            safeExecute($q, [$cleanSlug]);
            $existingApiUrls = array_flip(array_map('trim', $q->fetchAll(PDO::FETCH_COLUMN)));
        
            $newChapCount = 0;
        
            foreach ($detail['chapters'] ?? [] as $sv) {
                $srv = $sv['server_name'] ?? '';
                foreach ($sv['server_data'] as $c) {
                    $apiUrl = trim($c['chapter_api_data'] ?? '');
                    if (!$apiUrl || isset($existingApiUrls[$apiUrl])) continue;
        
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
        
                    $existingApiUrls[$apiUrl] = true; // đánh dấu đã thêm
                    $newChapCount++;
                }
            }
        
            $log .= ($isNew ? "✅ Thêm mới: " : "🔁 Cập nhật: ") . $detail['name'] . " ($cleanSlug)\n";
            $log .= "📦 Chương mới thêm: $newChapCount\n";
            $totalCrawled++;
        }

    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Crawl Nhiều Slug</title>
</head>
<body style="font-family:sans-serif; padding:20px;">
  <h2>🕷️ Crawl Truyện theo JSON Slug</h2>
  <form method="POST">
    <label>Nhập JSON chứa danh sách slug:</label><br>
    <textarea name="json_data" rows="15" cols="100" placeholder='Dán JSON chứa slug từ file A ở đây...' required><?= htmlspecialchars($_POST['json_data'] ?? '') ?></textarea><br><br>
    <button type="submit">🚀 Bắt đầu Crawl</button>
  </form>

  <?php if ($log): ?>
    <h3>Kết quả:</h3>
    <pre style="background:#f4f4f4;padding:10px;white-space:pre-wrap;"><?= htmlspecialchars($log) ?></pre>
    <p><strong>🔢 Tổng số truyện đã xử lý:</strong> <?= $totalCrawled ?></p>
  <?php endif; ?>
</body>
</html>
