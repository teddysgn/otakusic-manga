<?php
$imagePath = $_SERVER['DOCUMENT_ROOT'] . '/public/uploads/manga/13/thumb.jpg';

// Đường dẫn logo
$logoPath = $_SERVER['DOCUMENT_ROOT'] . '/public/uploads/logo/logo.png';

// Đường dẫn lưu kết quả
$savePath = $_SERVER['DOCUMENT_ROOT'] . '/public/uploads/test/test_watermark.png';

// Kiểm tra tồn tại
if (!file_exists($imagePath)) {
    die("Ảnh gốc không tồn tại: $imagePath");
}
if (!file_exists($logoPath)) {
    die("Logo không tồn tại: $logoPath");
}

// Tạo image resource từ ảnh gốc
$mime = mime_content_type($imagePath);
switch ($mime) {
    case 'image/jpeg':
        $image = imagecreatefromjpeg($imagePath);
        break;
    case 'image/png':
        $image = imagecreatefrompng($imagePath);
        break;
    case 'image/gif':
        $image = imagecreatefromgif($imagePath);
        break;
    case 'image/webp':
        $image = imagecreatefromwebp($imagePath);
        break;
    default:
        die("Định dạng ảnh không hỗ trợ: $mime");
}

// Tạo image resource từ logo
$logo = imagecreatefrompng($logoPath);

// Kích thước ảnh gốc
$imageWidth = imagesx($image);
$imageHeight = imagesy($image);

// Kích thước logo gốc
$logoWidth = imagesx($logo);
$logoHeight = imagesy($logo);

// Resize logo về 20% chiều rộng ảnh gốc
$newLogoWidth = intval($imageWidth * 0.2);
$newLogoHeight = intval(($newLogoWidth / $logoWidth) * $logoHeight);

// Tạo ảnh logo mới
$resizedLogo = imagecreatetruecolor($newLogoWidth, $newLogoHeight);
// Bảo toàn alpha (trong suốt)
imagealphablending($resizedLogo, false);
imagesavealpha($resizedLogo, true);
imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoWidth, $newLogoHeight, $logoWidth, $logoHeight);

// Copy logo lên ảnh gốc (góc trên bên trái)
$destX = 10; // cách lề trái 10px
$destY = 10; // cách lề trên 10px
$copied = imagecopy($image, $resizedLogo, $destX, $destY, 0, 0, $newLogoWidth, $newLogoHeight);

if (!$copied) {
    die("Không thể dán watermark lên ảnh.");
}

// Lưu file mới
$saveResult = imagepng($image, $savePath, 6);
if ($saveResult) {
    echo "✅ Đã gắn watermark và lưu tại: $savePath";
} else {
    die("❌ Không lưu được ảnh sau khi watermark.");
}

// Giải phóng bộ nhớ
imagedestroy($image);
imagedestroy($logo);
imagedestroy($resizedLogo);
?>