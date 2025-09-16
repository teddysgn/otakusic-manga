<?php
$log = '';
$slugs = [];
$jsonOutput = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['page'])) {
    $page = (int)$_GET['page'];
    if ($page < 1) {
        $log = "❌ Số trang không hợp lệ.";
    } else {
        $apiUrl = "https://otruyenapi.com/v1/api/danh-sach/truyen-moi?page=$page";
        $json = @file_get_contents($apiUrl);
        $data = $json ? json_decode($json, true) : null;

        if (!$data || empty($data['data']['items'])) {
            $log = "❌ Không lấy được dữ liệu từ API hoặc không có truyện trên trang này.";
        } else {
            foreach ($data['data']['items'] as $item) {
                $slug = $item['slug'] ?? '';
                if ($slug) {
                    $slugs[] = $slug;
                }
            }
        
            $log = "✅ Danh sách slug truyện trên trang $page:\n\n" . implode("\n", $slugs);
        
            // 👉 Chia mảng slug thành 3 phần
            $chunks = array_chunk($slugs, ceil(count($slugs) / 2));
        
            // Tạo mảng các JSON nhỏ
            $jsonChunks = [];
            foreach ($chunks as $index => $chunk) {
                $jsonChunks[] = json_encode([
                    'page' => $page,
                    'part' => $index + 1,
                    'count' => count($chunk),
                    'slugs' => $chunk
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Liệt kê Slug theo Trang</title>
</head>
<body style="font-family:sans-serif; padding:20px;">
  <h2>📚 Liệt kê Slug Truyện theo Trang</h2>
  <form method="GET">
    <label>Nhập số trang (page):
      <input type="number" name="page" min="1" value="<?= htmlspecialchars($_GET['page'] ?? 1) ?>" required />
    </label>
    <button type="submit">📥 Lấy danh sách</button>
  </form>

  <?php if ($log): ?>
    <h3>Kết quả Slug:</h3>
    <pre style="background:#f4f4f4;padding:10px;"><?= htmlspecialchars($log) ?></pre>
  <?php endif; ?>

  <?php if (!empty($jsonChunks)): ?>
  <h3>🎁 JSON Output chia 2 phần:</h3>
  <?php foreach ($jsonChunks as $i => $chunk): ?>
    <h4>Phần <?= $i + 1 ?>:</h4>
    <textarea rows="10" cols="100" readonly style="background:#f0f0f0;"><?= $chunk ?></textarea>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
