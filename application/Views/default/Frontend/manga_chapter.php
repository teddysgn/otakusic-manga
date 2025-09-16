<?php
    namespace System\Libraries;
    
    ?>
<!DOCTYPE html>
<html lang="en">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <?php
    Render::block('head', [
            'layout' => 'default', 
            'title' => $title,
            'schema' => [
                'description'   => 'Đọc truyện ' . $details['name'] . ' Chương ' . $currentChapter['chapter_name'] . ' tại Otakusic. ' .$details['content'],
                'image'         => '/public/uploads/logo/logo.png',
                'url'           => chapter_url('manga', $currentChapter['manga_slug'], $currentChapter['chapter_slug']),
                'type'          => 'article'
            ]
        ]);
?>
    <style>
        .swiper {
        width: 100%;
        padding-bottom: 20px;
        }
        .swiper-slide img {
        max-height: 80vh;
        object-fit: contain;
        }
        .reading-options {
        transition: opacity 0.3s ease;
        }
        .page-image {
        max-width: 100%;
        margin: 0 auto;
        transition: max-width 0.3s ease;
        }
        .page-image.size-small {
        max-width: 60%;
        }
        .page-image.size-medium {
        max-width: 75%;
        }
        .page-image.size-large {
        max-width: 100%;
        }
        .chapter-dropdown {
        max-height: 300px;
        overflow-y: auto;
        }
        @media (max-width: 768px) {
        .reading-controls {
        flex-direction: column;
        }
        }
        .bottom-bar {
        transition: transform 0.3s ease;
        }
        .bottom-bar.hidden-bar {
        transform: translateY(100%);
        }
        .settings-panel {
        transition: all 0.3s ease;
        }
        .bg-color-selected {
        outline: 2px solid #ff4d8d;
        outline-offset: 2px;
        }
        .swiper-button-prev::after,
        .swiper-button-next::after {
        display: none !important;
        }
    </style>
    <body class="chapter-dropdown inset-0 bg-white z-0">
        <!-- Header -->
        <?php
            Render::block('header', ['layout' => 'default']);
            ?>
        <?php Render::block('Api', ['layout' => 'view', 'slug' => $details['slug'], 'chapter_id' => $currentChapter['id']]); ?>
        <!-- Reading Content -->
        <div class="container mx-auto py-6" id="reader-container">
            <div class="max-w-4xl mx-auto flex flex-col items-center justify-center">
                <!-- Current Chapter Info (Minimal) -->
                <div class="text-center mb-6">
                    <a href="<?= manga_detail($details['slug']); ?>">
                        <h1 class="text-xl font-bold text-dark hover:text-primary" title="<?php echo htmlspecialchars($details['name']); ?>"><?php echo htmlspecialchars($details['name']); ?></h1>
                    </a>
                    <?php
                        // Loại bỏ tiền tố "tap-" nếu có
                        $chapter_slug = str_replace('chuong-', '', $currentChapter['chapter_slug']);
                        
                        
                        ?>
                    <!-- Hiển thị chương hiện tại -->
                    <?php if ($currentChapter || !$error): ?>
                    <h2 class="text-md text-dark" id="chapter-title-top">
                        Chương <?php echo htmlspecialchars($currentChapter['chapter_name']); ?>
                        <?php echo $currentChapter['chapter_title'] ? ': ' . htmlspecialchars($currentChapter['chapter_title']) : ''; ?>
                    </h2>
                    <?php else: ?>
                    <div class="h-[300px] my-6">
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTipwqJ-oePsXeIKkwAkblLZr4qYyn5RZzCSA&s" width="100%">
                    </div>
                    <?php endif; ?>
                </div>
                <?php
                    if(!$error && $type == 'crawl'){
                        // API URL
                        $url = $link;
                    
                        // Khởi tạo cURL session
                        $ch = curl_init();
                    
                        // Cấu hình cURL để thực hiện GET request
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    
                        // Bật chế độ nén (gzip) để giảm băng thông và tăng tốc độ tải
                        curl_setopt($ch, CURLOPT_ENCODING, 'gzip');
                    
                        // Thực hiện cURL request và lưu kết quả vào biến
                        $response = curl_exec($ch);
                    
                        // Kiểm tra lỗi nếu có
                        if (curl_errno($ch)) {
                            echo 'Error:' . curl_error($ch);
                        } else {
                            // Chuyển kết quả JSON về mảng PHP
                            $data = json_decode($response, true);
                    
                            // Kiểm tra nếu API trả về kết quả thành công
                            if ($data['status'] == 'success') {
                                // Lấy thông tin hình ảnh từ kết quả
                                $images = $data['data']['item']['chapter_image'];
                    
                                // Sử dụng một biến để lưu tất cả kết quả cần hiển thị
                                $output = '<div id="image-wrapper" class="flex flex-col">';
                                $output .= "<img src='/public/uploads/home/chapter_banner.jpg' alt='Chapter Banner' class='page-image' loading='lazy' draggable='false' oncontextmenu='return false;'>";
                                // Lặp qua từng hình ảnh và lưu vào biến $output
                                foreach ($images as $image) {
                                    $imageUrl = $data['data']['domain_cdn'] . '/' . $data['data']['item']['chapter_path'] . '/' . $image['image_file'];
                                    $output .= "<img src='" . $imageUrl . "' alt='Chapter " . $data['data']['item']['chapter_name'] . " Page " . $image['image_page'] . "' class='page-image' loading='lazy' draggable='false' oncontextmenu='return false;'>";
                                }
                                
                                $output .= '</div>';
                    
                                // Hiển thị tất cả kết quả một lần
                                echo $output;
                            } else {
                                echo "Không tìm thấy dữ liệu.";
                            }
                        }
                    
                        // Đóng cURL session
                        curl_close($ch);
                    } 
                    else {
                        $images = json_decode($link);
                        echo '<div id="image-wrapper" class="flex flex-col">';
                        echo '<img style="width: 75%" src="/public/uploads/home/chapter_banner.jpg" alt="Chapter Banner" class="page-image" loading="lazy" draggable="false" oncontextmenu="return false;">';
                        foreach($images as $image){
                            echo '<img style="width: 75%" src="/public/uploads/chapter/'.$chapters['data'][0]['manga_slug'].'/'.$chapter_number.'/'.$image.'" alt="'.$details['name'].' - Chương '.$chapter_number.'" class="page-image" loading="lazy" draggable="false" oncontextmenu="return false;">';
                        }
                        echo '</div>';
                        
                    }
                    ?>
            </div>
            <div id="swiper-wrapper" class="hidden w-full">
                <div class="swiper mySwiper">
                    <div class="swiper-wrapper">
                        <!-- ảnh sẽ được thêm bằng JS -->
                    </div>
                    <div class="swiper-button-prev inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0 h-10 w-10 opacity-70 hover:opacity-100 bg-gray-700 text-white hover:bg-gray-600" tabindex="0" role="button" aria-label="Previous slide">
                        <svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-chevron-left h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="m15 18-6-6 6-6"></path>
                        </svg>
                    </div>
                    <!-- Nút NEXT -->
                    <div class="swiper-button-next inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0 h-10 w-10 opacity-70 hover:opacity-100 bg-gray-700 text-white hover:bg-gray-600" tabindex="0" role="button" aria-label="Next slide">
                        <svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-chevron-right h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="m9 18 6-6-6-6"></path>
                        </svg>
                    </div>
                    <div id="custom-pagination" class="flex items-center gap-4 px-4 mt-6">
                        <span class="relative flex w-full touch-none select-none items-center flex-1" id="pagination-slider">
                        <span class="relative h-2 w-full grow overflow-hidden rounded-full bg-gray-700">
                        <span id="progress-bar" class="absolute h-full bg-primary transition-all duration-300" style="left: 0%; right: 100%;"></span>
                        </span>
                        <span id="progress-thumb" class="transition-all duration-300" style="transform: translateX(-50%); position: absolute; left: 0%;">
                        <span role="slider" class="block h-5 w-5 rounded-full border-2 border-primary bg-gray-100 ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2" tabindex="0"></span>
                        </span>
                        </span>
                        <span id="slide-counter" class="text-sm text-gray-300">
                        Trang 1 / 1
                        </span>
                        <button id="auto-flip-btn" class="inline-flex items-center justify-center gap-2 text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 bg-gray-100 text-gray-900 hover:text-white hover:bg-gray-800 h-9 rounded-md px-3 whitespace-nowrap border border-gray-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-play h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <polygon points="6 3 20 12 6 21 6 3"></polygon>
                            </svg>
                            Tự động
                        </button>
                    </div>
                </div>
            </div>
            <div id="comment-section" class="mx-auto p-8">
                <?php
                    Render::block('Comment', [
                            'layout' => 'default', 
                            'manga_slug' => $details['slug'],
                            'chapter_slug' => $currentChapter['chapter_slug']
                        ]
                    );
                ?>
            </div>
        </div>
        
        
        <?php if(!$error): ?>
        <!-- Combined Bottom Navigation and Reading Info -->
        <div id="bottom-bar" class="fixed bottom-0 left-0 right-0 bg-[#02bff3] z-40 bottom-bar">
            <!-- Bottom Navigation -->
            <div class="mx-auto px-8 py-2">
                <!-- Toggle Button for Bottom Bar -->
                <div class="absolute bottom-20 right-4 z-[60]">
                    <button id="toggle-bottom-bar" class="bg-primary hover:bg-secondary text-white p-3 rounded-full shadow-lg" title="Cài đặt">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                    </button>
                </div>
                <div class="flex justify-between items-center">
                    <?php
                        $prevChapter = null;
                        $nextChapter = null;
                        
                        usort($chapters['data'], function ($a, $b) {
                            return (float)$a['chapter_name'] <=> (float)$b['chapter_name'];
                        });
                        
                        foreach ($chapters['data'] as $index => $chapter) {
                            if ($chapter['chapter_slug'] == $chapter_slug) {
                                $prevIndex = $index - 1;
                                $nextIndex = $index + 1;
                                
                               
                        
                                if ($prevIndex >= 0 && isset($chapters['data'][$prevIndex])) {
                                    $prevChapter = $chapters['data'][$prevIndex];
                                }
                                if ($nextIndex < count($chapters['data']) && isset($chapters['data'][$nextIndex])) {
                                    $nextChapter = $chapters['data'][$nextIndex];
                                }
                                
                                break;
                            }
                        }
                        ?>
                    <?php if ($prevChapter != null): ?>
                    <a href="<?= chapter_url('manga', $prevChapter['manga_slug'], $prevChapter['chapter_slug'])?>" title="Chương trước"
                        class="bg-white text-primary hover:bg-primary hover:text-white px-4 py-2 rounded-full transition flex items-center gap-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>
                    <?php endif; ?>
                    <button id="settings-btn" class="bg-white text-primary hover:bg-primary hover:text-white px-3 py-2 rounded-full transition" title="Cài đặt">
                        <i class="fa-solid fa-gear"></i>
                    </button>
                    <!-- Báo cáo   -->
                    <button id="report-btn" class="text-primary bg-white hover:bg-primary hover:text-white px-3 py-2 rounded-full transition" title="Báo cáo">
                        <i class="fa-solid fa-flag"></i>
                    </button>
                    <a href="<?= base_url(); ?>" class="bg-white text-primary rounded-full px-3 py-2 hover:bg-primary hover:text-white transition" title="Trang chủ">
                        <i class="fa-solid fa-house"></i>
                    </a>
                    
                    <div class="relative">
                        <button id="chapter-select-btn" class="flex items-center gap-2 hover:text-white text-primary px-4 py-2 rounded-lg transition" title="Danh sách chương">
                            <span>Chương</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="chapter-dropdown" class="hidden absolute bottom-full mb-2 -left-24 w-60 bg-dark rounded-lg shadow-lg z-[60]">
                            <div class="p-2">
                                <input
                                    type="text"
                                    placeholder="Tìm kiếm..."
                                    id="chapterSearch"
                                    class="w-full bg-darkgray text-white px-3 py-2 rounded-md focus:outline-none focus:ring-2 focus:ring-primary mb-2">
                                <div id="chapter-list" class="space-y-1 max-h-96 overflow-y-auto chapter-dropdown">
                                    <div class="text-center text-gray-400 py-2">Đang tải...</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($nextChapter): ?>
                    <a href="<?= chapter_url('manga', $nextChapter['manga_slug'], $nextChapter['chapter_slug'])?>" title="Chương sau"
                        class="bg-primary hover:bg-white hover:text-primary text-white px-4 py-2 rounded-full transition flex items-center gap-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div id="report-modal" class="fixed inset-0 bg-black bg-opacity-70 z-[60] flex items-center justify-center hidden">
            <div class="bg-dark rounded-lg max-w-md w-full p-6 shadow-xl" id="modalContent">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-white">Báo lỗi</h3>
                    <button class="close-modal text-gray-400 hover:text-gray-200">
                    <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="report-form">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-white text-sm font-medium mb-2" for="report-reason">
                            Lý do truyện đang bị lỗi
                            </label>
                            <select id="report-reason" name="type" class="w-full px-3 py-2 bg-dark-200 border border-dark-100 rounded-md focus:outline-none focus:ring-2 focus:ring-primary text-gray-200 dark-select">
                                <option value="picture">Hình lỗi, không thấy hình</option>
                                <option value="duplicate">Chapter bị trùng</option>
                                <option value="translation">Chapter chưa dịch</option>
                                <option value="adult">Truyện 18+</option>
                                <option value="another">Lỗi khác</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-white text-sm font-medium mb-2" for="fullname">
                            Mô tả lỗi
                            </label>
                            <textarea name="content" rows="5" class="bg-dark w-full px-3 py-2 border border-dark-100 rounded-md focus:outline-none focus:ring-2 focus:ring-primary text-white"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" class="close-modal px-4 py-2 border border-dark-100 rounded-md text-white hover:bg-dark-200 transition">
                        Hủy
                        </button>
                        <button type="submit" class="px-4 py-2 bg-primary text-white rounded-md hover:bg-secondary transition">
                        Gửi yêu cầu
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Toast thông báo -->
        <div id="success-toast" style="z-index: 1000;"
            class="fixed top-4 right-4 bg-green-900 text-green-100 px-6 py-3 rounded-md shadow-lg flex items-center space-x-2
            transform translate-y-20 opacity-0 pointer-events-none transition-all duration-500">
            <i id="toast-icon" class="fas fa-check-circle text-green-300"></i>
            <span id="toast-message">Nội dung thông báo</span>
            <button class="ml-4 hover:text-white focus:outline-none" id="close-toast">
            <i id="toast-close-icon" class="fas fa-times text-green-300"></i>
            </button>
        </div>
        <!-- Settings Panel (hidden by default) -->
        <div id="settings-panel" class="hidden bg-dark border border-gray-700 rounded-lg p-4 fixed bottom-24 right-4 z-[60] w-72 shadow-xl settings-panel">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-white font-bold">Cài đặt</h3>
                <button id="close-settings" class="text-gray-400 hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-300 mb-2">Màu nền</label>
                    <div class="flex gap-2">
                        <button class="w-8 h-8 bg-black border border-gray-600 rounded-full" data-bg-color="black"></button>
                        <button class="w-8 h-8 bg-gray-800 border border-gray-600 rounded-full" data-bg-color="gray-800"></button>
                        <button class="w-8 h-8 bg-gray-200 border border-gray-600 rounded-full" data-bg-color="gray-200"></button>
                        <button class="w-8 h-8 bg-amber-50 border border-gray-600 rounded-full" data-bg-color="amber-50"></button>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-300 mb-2">Kích thước</label>
                    <div class="flex gap-2 justify-between">
                        <button id="size-small" class="bg-darkgray hover:bg-primary text-white px-3 py-1 rounded-md text-sm">Nhỏ</button>
                        <button id="size-medium" class="bg-primary text-white px-3 py-1 rounded-md text-sm">Vừa</button>
                        <button id="size-large" class="bg-darkgray hover:bg-primary text-white px-3 py-1 rounded-md text-sm">Lớn</button>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-300 mb-2">Hướng đọc</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button data-layout="vertical" class="layout-btn active gap-1 whitespace-nowrap text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 h-9 rounded-md px-3 flex items-center justify-start border border-gray-600 hover:bg-gray-300 hover:text-gray-600 bg-primary text-gray-100">
                            <svg class="lucide lucide-scroll-text w-4 h-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path d="M15 12H10M15 8H10M19 17V5a2 2 0 0 0-2-2H4"></path>
                                <path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"></path>
                            </svg>
                            Dọc
                        </button>
                        <button data-layout="horizontal" class="layout-btn gap-1 whitespace-nowrap text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 h-9 rounded-md px-3 flex items-center justify-start border border-gray-600 hover:bg-gray-300 hover:text-gray-600">
                            <svg class="lucide lucide-panel-right w-4 h-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                                <path d="M15 3v18"></path>
                            </svg>
                            Ngang
                        </button>
                        <button data-layout="double" class="layout-btn gap-1 whitespace-nowrap text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 h-9 rounded-md px-3 flex items-center justify-start border border-gray-600 hover:bg-gray-300 hover:text-gray-600">
                            <svg class="lucide lucide-columns2 w-4 h-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                                <path d="M12 3v18"></path>
                            </svg>
                            Trang đôi
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="auth-popup" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-[999]">
            <div class="bg-white rounded-lg w-full max-w-[90%] lg:max-w-lg p-6 relative">
                <button onclick="document.getElementById('auth-popup').classList.add('hidden')" class="absolute top-2 text-lg right-2 text-gray-500 hover:text-gray-800">&times;</button>
                
                <div class="flex mb-4">
                    <button id="tab-login"
                        class="flex-1 p-2 border-b-2 border-primary text-primary font-semibold transition-colors hover:text-primary hover:border-primary">
                        Đăng nhập
                    </button>
                    <button id="tab-register"
                        class="flex-1 p-2 border-b-2 border-transparent text-black hover:border-primary hover:text-primary transition-colors">
                        Đăng ký
                    </button>
                </div>
                
                <div id="content-login">
                    <form class"auth-popup" id="login-form" action="<?= base_url('api/auth/login'); ?>" method="POST" autocomplete="off">
                        <div class="form-group mb-3">
                            <label for="register-username" class="text-white">Username</label>
                            <input type="text" id="login-username" name="username" placeholder="Nhập username" value="<?= $input['username'] ?? ''; ?>">
                            <span class="error">Username phải có từ 6 - 30 ký tự</span>
                        </div>
                        <div class="form-group mb-3">
                            <label for="login-password" class="text-white">Password</label>
                            <input type="password" id="login-password" name="password" placeholder="Nhập password">
                            <span class="error">Password phải có ít nhất 6 ký tự</span>
                        </div>
                       
                        <button type="submit" class="submit-btn bg-primary hover:bg-secondary text-white text-center font-bold py-3 px-6 rounded-full transition flex-1">Đăng nhập</button>
                        
                    </form>
                </div>
                
                <div id="content-register" class="hidden">
                    <form class"auth-popup" id="register-form" action="<?= base_url('api/auth/register'); ?>" method="POST">
                        <div class="form-group mb-3">
                            <label for="register-username" class="text-white">Username</label>
                            <input type="text" id="register-username" name="username" placeholder="Nhập username" value="<?= $input['username'] ?? ''; ?>">
                            <span class="error">Username phải có từ 6 - 30 ký tự</span>
                        </div>
                        <div class="form-group mb-3">
                            <label for="register-email">Email</label>
                            <input type="email" id="register-email" name="email" placeholder="Nhập email" value="">
                            <span class="error">Email phải có từ 6 - 30 ký tự</span>
                        </div>
                        <div class="form-group">
                            <label>Giới tính</label>
                            <div class="grid grid-cols-3 gap-4">
                                <label class="text-white"><input type="radio" name="gender" value="male"> Nam</label>
                                <label class="text-white"><input type="radio" name="gender" value="female"> Nữ</label>
                            </div>
                            <span class="error">Vui lòng chọn giới tính</span>
                        </div>
                        <div class="form-group mb-3">
                            <label for="register-password" class="text-white">Password</label>
                            <input type="password" id="register-password" name="password" placeholder="Nhập password">
                            <span class="error">Password phải có ít nhất 6 ký tự</span>
                        </div>
                        <div class="form-group mb-3">
                            <label for="register-confirm" class="text-white">Nhập lại Password</label>
                            <input type="password" id="register-confirm" name="confirm" placeholder="Nhập lại password">
                            <span class="error">Nhập lại password không khớp</span>
                        </div>
                        <div class="form-group mb-3">
                            <label for="register-fullname" class="text-white">Mã giới thiệu (Nếu có)</label>
                            <input type="text" id="user_key" name="user_key" placeholder="Nhập mã giới thiệu" value="<?= $input['user_key'] ?? ''; ?>">
                            <span class="error"></span>
                        </div>
                        <button type="submit" class="submit-btn bg-primary hover:bg-secondary text-white text-center font-bold py-3 px-6 rounded-full transition flex-1">Tạo tài khoản</button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Popup ẩn sẵn -->
        <div id="activationPopup" class="fixed inset-0 bg-white bg-opacity-50 flex items-center justify-center hidden">
            <div class="bg-white rounded-xl shadow-lg w-96 p-6">
                <h2 class="text-xl font-bold mb-4 text-primary">Kích hoạt tài khoản</h2>
                <p class="mb-3 text-gray-500">Nhập mã xác thực được gửi về email của bạn</p>
            
                <input type="text" id="activationCode" class="border rounded w-full p-2 mb-3 text-dark bg-white" placeholder="Mã xác thực">
        
                <div class="flex justify-between">
                    <button id="sendActivation" class="bg-primary text-white px-4 py-2 rounded">Xác thực</button>
                    <button id="resendActivation" class="bg-gray-200 px-4 py-2 rounded text-dark">Gửi lại mã</button>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
        <?php
            Render::block('footer', ['layout' => 'default']);
            ?>
        <?php if(!$error): ?>
        <script>
            const chapterSelectBtn = document.getElementById('chapter-select-btn');
            const chapterDropdown = document.getElementById('chapter-dropdown');
            const chapterSearch = document.getElementById('chapterSearch');
            const chapterList = document.getElementById('chapter-list');
        
            let chaptersData = [];
            const currentSlug = '<?= $currentChapter['chapter_slug'] ?? '' ?>';
        
            // Toggle dropdown
            chapterSelectBtn.addEventListener('click', () => {
                chapterDropdown.classList.toggle('hidden');
        
                if (!chapterDropdown.classList.contains('hidden') && chaptersData.length === 0) {
                    loadChapters();
                }
            });
        
            // Đóng khi click ngoài
            document.addEventListener('click', (e) => {
                if (!chapterSelectBtn.contains(e.target) && !chapterDropdown.contains(e.target)) {
                    chapterDropdown.classList.add('hidden');
                }
            });
        
            // Load chapter qua AJAX
            function loadChapters(retryCount = 0, maxRetries = 3) {
                const mangaSlug = '<?= $details['slug'] ?>';
                chapterList.innerHTML = '<div class="text-center text-gray-400 py-2">Đang tải...</div>';
            
                fetch(`/api/manga/chapter?manga_slug=${mangaSlug}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.chapters.length > 0) {
                            chaptersData = data.chapters;
                            renderChapterList('');
                        } else {
                            chapterList.innerHTML = '<div class="text-center text-gray-400 py-2">Không có chương nào.</div>';
                        }
                    })
                    .catch(() => {
                        if (retryCount < maxRetries) {
                            // Gọi lại sau 1 giây
                            setTimeout(() => loadChapters(retryCount + 1, maxRetries), 1000);
                        } else {
                            chapterList.innerHTML = '<div class="text-center text-red-400 py-2">Tải thất bại!</div>';
                        }
                    });
            }

            
            function formatDateTime(datetimeStr) {
                // datetimeStr: "2025-07-06 11:55:02"
                if (!datetimeStr) return '';
            
                const [datePart, timePart] = datetimeStr.split(' ');
                const [year, month, day] = datePart.split('-');
                const [hour, minute] = timePart.split(':');
            
                return `${hour}:${minute} ${day}/${month}/${year}`;
            }
            
        
            // Render list
            function renderChapterList(filter) {
                chapterList.innerHTML = '';
        
                let count = 0;
                chaptersData.forEach(chapter => {
                    
                    let classChapter = chapter.chapter_slug == '<?= $currentChapter['chapter_slug']; ?>' ? 'text-primary' : 'text-white';
                    let classCreated = chapter.chapter_slug == '<?= $currentChapter['chapter_slug']; ?>' ? 'text-primary' : 'text-gray-400';
                    const text = `Chương ${chapter.chapter_name}` + (chapter.chapter_title ? `: ${chapter.chapter_title}` : '');
                    if (text.toLowerCase().includes(filter.toLowerCase())) {
                        count++;
                        
                        let html = '';
                        let classes = "block px-3 py-2 rounded-md transition";
        
                        if (chapter.chapter_slug === currentSlug) {
                            classes += " bg-primary/30";
                        }
        
                        if (chapter.status === 'inactive') {
                            // Trường hợp chương chưa công khai, hiển thị thời gian mở
                            const time = formatDateTime(chapter.public_at);
                            html += `
                                <div class="rounded-md p-4 hover:bg-white/10 transition group cursor-pointer opacity-50 flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6 1a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div>
                                        <h3 class="font-medium text-yellow-400">Chương ${chapter.chapter_name} <br><span class="text-sm">(Sẽ mở lúc ${time})</span></h3>
                                        ${chapter.chapter_title ? `<p class="text-gray-400 text-sm mt-1">${chapter.chapter_title}</p>` : ''}
                                    </div>
                                </div>
                            `;
                        } else if (chapter.is_locked) {
                            // Trường hợp chương đã công khai nhưng bị khóa (phải đăng nhập)
                            html += `
                                <div class="rounded-md p-4 hover:bg-white/10 transition group cursor-pointer opacity-50 flex items-center gap-2" data-toggle="auth-popup">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c1.657 0 3-1.343 3-3V5a3 3 0 00-6 0v3c0 1.657 1.343 3 3 3z" />
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5V11z" />
                                    </svg>
                                    <div>
                                        <h3 class="font-medium text-gray-400">Chương ${chapter.chapter_name} </br><span class="text-primary">(Đăng nhập để đọc)</span></h3>
                                        ${chapter.chapter_title ? `<p class="text-gray-400 text-sm mt-1">${chapter.chapter_title}</p>` : ''}
                                        <p class="text-gray-500 text-xs mt-1">${chapter.updated_at ? formatDateTime(chapter.updated_at) : ''}
                                        </p>
                                    </div>
                                </div>
                            `;
                        } else {
                            // Trường hợp tự do đọc
                            const isRead = chapter.is_read || localStorage.getItem(`read_<?php echo $details['slug']; ?>_${chapter.chapter_slug}`) === '1';
                            const readClass = isRead ? 'text-gray-400' : 'text-primary';
                            const hoverClass = isRead ? 'group-hover:text-primary' : 'group-hover:text-primary';
                            const readLabel = isRead ? '<span class="text-xs ml-1 text-[#02bff3]">(Đã đọc)</span>' : '';
                            html += `
                                <a href="/doc-truyen/<?php echo $details['slug']; ?>/chuong-${chapter.chapter_slug}" title="Chương ${chapter.chapter_name}">
                                    <div class="rounded-md p-4 hover:bg-white hover:border hover:border-primary transition group cursor-pointer ${classChapter}">
                                        <h3 class="font-medium group-hover:text-primary transition">
                                            Chương ${chapter.chapter_name} ${readLabel}
                                        </h3>
                                        ${chapter.chapter_title ? `<p class="text-gray-200 group-hover:text-primary transition text-sm mt-1">${chapter.chapter_title}</p>` : ''}
                                        <p class="${classCreated} group-hover:text-primary transition text-xs mt-1">
                                            ${chapter.updated_at ? formatDateTime(chapter.updated_at) : ''}
                                        </p>
                                    </div>
                                </a>
                            `;

                        }
        
                        chapterList.innerHTML += html;
                        
                    }
                });
        
                if (count === 0) {
                    chapterList.innerHTML = '<div class="text-center text-gray-400 py-2">Không tìm thấy chương.</div>';
                }
            }
        
            // Tìm kiếm realtime
            chapterSearch.addEventListener('input', (e) => {
                renderChapterList(e.target.value);
            });
        </script>
        
        <script>
            document.addEventListener('click', function(e) {
                const target = e.target.closest('[data-toggle="auth-popup"]');
                if (target) {
                    const chapterSlug = target.getAttribute('data-chapter-slug');
                    // Mở modal
                    const modal = document.getElementById('auth-popup');
                    modal.classList.remove('hidden');
            
                    // Gọi API load nội dung chương
                    fetch(`/api/chapter?slug=${chapterSlug}`)
                        .then(res => res.json())
                        .then(data => {
                            modal.querySelector('.modal-content').innerHTML = data.content;
                        });
                }
            });
        </script>
        
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const mangaSlug = '<?php echo $details['slug']; ?>';
                const chapterSlug = '<?php echo $currentChapter['chapter_slug']; ?>';
                const GetIDmaxRetries = 3;
        
                async function markChapterAsRead(retryCount = 0) {
                    try {
                        const res = await fetch('/api/users/getId');
                        const data = await res.json();
        
                        if (data.id) {
                            // Người dùng đã đăng nhập => gửi API đánh dấu đã đọc
                            await fetch('/api/users/readChapter', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ manga_slug: mangaSlug, chapter_slug: chapterSlug })
                            });
                        } else {
                            console.log('Chưa đăng nhập');
                        }
                    } catch (err) {
                        if (retryCount < GetIDmaxRetries) {
                            console.warn(`Thử lại lần ${retryCount + 1} sau lỗi:`, err);
                            setTimeout(() => markChapterAsRead(retryCount + 1), 1000); // Thử lại sau 1 giây
                        } else {
                            console.error('Lỗi kiểm tra đăng nhập sau nhiều lần thử:', err);
                        }
                    }
                }
        
                markChapterAsRead();
            });
        </script>
    
        <script>
            const settingModal = document.getElementById('settings-panel');
            const settingBtn = document.getElementById('settings-btn');
            const closeSettingBtn = document.getElementById('close-settings');
            
            settingBtn.addEventListener('click', () => {
                settingModal.classList.toggle('hidden');
            });
            
            closeSettingBtn.addEventListener('click', () => {
                settingModal.classList.add('hidden');
            });
            
            // Toggle bottom bar
            const toggleBottomBarBtn = document.getElementById('toggle-bottom-bar');
            const bottomBar = document.getElementById('bottom-bar');
    
            toggleBottomBarBtn.addEventListener('click', () => {
                bottomBar.classList.toggle('hidden-bar');
    
                // Change icon based on state
                const svg = toggleBottomBarBtn.querySelector('svg');
                if (bottomBar.classList.contains('hidden-bar')) {
                    svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />';
                } else {
                    svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />';
                }
            });
    
            // Image size controls
            const sizeSmallBtn = document.getElementById('size-small');
            const sizeMediumBtn = document.getElementById('size-medium');
            const sizeLargeBtn = document.getElementById('size-large');
            const pageImages = document.querySelectorAll('.page-image');
    
            function setImageSize(size) {
                // Remove all size classes
                pageImages.forEach(img => {
                    img.classList.remove('size-small', 'size-medium', 'size-large');
                    img.classList.add(`size-${size}`);
                    
                    switch (size) {
                        case 'small':
                            img.style.width = '60%';
                            img.style.height = 'auto';
                            break;
                        case 'medium':
                            img.style.width = '75%';
                            img.style.height = 'auto';
                            break;
                        case 'large':
                            img.style.width = '100%';
                            img.style.height = 'auto';
                            break;
                        default:
                            // Reset style nếu kích thước không hp lệ
                            img.style.width = '';
                            img.style.height = '';
                    }
                });
    
                // Update button states
                [sizeSmallBtn, sizeMediumBtn, sizeLargeBtn].forEach(btn => {
                    btn.classList.remove('bg-primary');
                    btn.classList.add('bg-darkgray', 'hover:bg-primary');
                });
    
                // Highlight active button
                const activeBtn = document.getElementById(`size-${size}`);
                activeBtn.classList.remove('bg-darkgray', 'hover:bg-primary');
                activeBtn.classList.add('bg-primary');
            }
    
            sizeSmallBtn.addEventListener('click', () => setImageSize('small'));
            sizeMediumBtn.addEventListener('click', () => setImageSize('medium'));
            sizeLargeBtn.addEventListener('click', () => setImageSize('large'));
    
            // Background color controls
            const bgColorButtons = document.querySelectorAll('[data-bg-color]');
            const body = document.body;
    
            bgColorButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const color = button.getAttribute('data-bg-color');
    
                    // Remove previous background classes
                    body.classList.remove('bg-black', 'bg-gray-800', 'bg-gray-200', 'bg-amber-50');
    
                    // Add new background class
                    body.classList.add(`bg-${color}`);
    
                    // Update text color based on background
                    if (color === 'gray-200' || color === 'amber-50') {
                        body.classList.remove('text-white');
                        body.classList.add('text-gray-900');
                    } else {
                        body.classList.remove('text-gray-900');
                        body.classList.add('text-white');
                    }
    
                    // Update selected button indicator
                    bgColorButtons.forEach(btn => {
                        btn.classList.remove('bg-color-selected');
                    });
                    button.classList.add('bg-color-selected');
                });
            });
        </script>
    
        <!--Chuyển đổi tab Login/Register -->
        <script>
            const tabLogin = document.getElementById('tab-login');
            const tabRegister = document.getElementById('tab-register');
            const contentLogin = document.getElementById('content-login');
            const contentRegister = document.getElementById('content-register');
        
            function activateTab(tab, content, otherTab, otherContent) {
                content.classList.remove('hidden');
                otherContent.classList.add('hidden');
                
                tab.classList.add('border-primary', 'text-primary');
                tab.classList.remove('border-transparent', 'text-black');
        
                otherTab.classList.remove('border-primary', 'text-primary');
                otherTab.classList.add('border-transparent', 'text-black');
            }
        
            tabLogin.addEventListener('click', () => {
                activateTab(tabLogin, contentLogin, tabRegister, contentRegister);
            });
        
            tabRegister.addEventListener('click', () => {
                activateTab(tabRegister, contentRegister, tabLogin, contentLogin);
            });
        </script>
        
        <!--Handle form Login/Register -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const loginForm = document.getElementById('login-form');
                const registerForm = document.getElementById('register-form');
            
                function isValidVietnamesePhone(phone) {
                    phone = phone.replace(/[\s\.\-]/g, '');
                    const regex = /^(0|\+84)(3[2-9]|5[6|8|9]|7[0|6-9]|8[1-9]|9[0-9])[0-9]{7}$/;
                    return regex.test(phone);
                }
            
                // Xử lý login submit
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    let isValid = true;
            
                    const username = document.getElementById('login-username');
                    const password = document.getElementById('login-password');
            
                    if (username.value.length < 6 || username.value.length > 30) {
                        username.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        username.parentElement.classList.remove('error');
                    }
            
                    if (password.value.length < 6 || password.value.length > 20) {
                        password.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        password.parentElement.classList.remove('error');
                    }
            
                    if (isValid) {
                        const formData = new FormData(loginForm);
                        fetch(loginForm.action, {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if(data.success) {
                                showToast('Đăng nhập thành công!');
                                
                                setTimeout(() => {
                                    location.reload();
                                }, 2000);
                            } else {
                                showErrors(loginForm, data.errors);
                            }
                        })
                        .catch(() => {
                            alert('Có lỗi xảy ra khi đăng nhập.');
                        });
                    }
                });
            
                // Xử lý register submit
                registerForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    let isValid = true;
            
                    const username = document.getElementById('register-username');
                    const email = document.getElementById('register-email');
                    const password = document.getElementById('register-password');
                    const confirm = document.getElementById('register-confirm');
            
                    if (username.value.length < 6 || username.value.length > 30) {
                        username.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        username.parentElement.classList.remove('error');
                    }
                    
                    if (email.value.length < 6 || email.value.length > 30) {
                        email.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        email.parentElement.classList.remove('error');
                    }
            
                    if (password.value.length < 6 || password.value.length > 20) {
                        password.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        password.parentElement.classList.remove('error');
                    }
            
                    if (confirm.value !== password.value) {
                        confirm.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        confirm.parentElement.classList.remove('error');
                    }
                    
                    // ✅ Validate gender radio (phải chọn 1)
                    const genderRadios = document.querySelectorAll('input[name="gender"]');
                    const genderGroup = document.querySelector('input[name="gender"]').parentElement.parentElement;
                    
                    const selectedGender = document.querySelector('input[name="gender"]:checked');
                    if (!selectedGender) {
                        genderGroup.parentElement.classList.add('error');
                        isValid = false;
                    } else {
                        genderGroup.classList.remove('error');
                    }
            
                    if (isValid) {
                        const formData = new FormData(registerForm);
                        fetch(registerForm.action, {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success && data.type === "activation") {
                                showToast('Đăng ký thành công! Vui lòng kích hoạt tài khoản');
                                document.getElementById('auth-popup').classList.add('hidden');
                                // Hiển thị popup nhập mã
                                showActivationPopup(data);
                            } else if (!data.success) {
                                showErrors(registerForm, data.errors);
                            }
                        })
                        .catch(() => {
                            alert('Có lỗi xảy ra khi đăng ký.');
                        });
                    }
                });
            
                function showErrors(form, errors) {
                    form.querySelectorAll('.error span').forEach(el => el.style.display = 'none');
                    for (const key in errors) {
                        const input = form.querySelector(`[name="${key}"]`);
                        if (input) {
                            const errorSpan = input.parentElement.querySelector('.error');
                            if (errorSpan) {
                                errorSpan.textContent = errors[key];
                                errorSpan.style.display = 'block';
                                input.parentElement.classList.add('error');
                            }
                        }
                    }
                }
                
                function showActivationPopup(data) {
                    const popup = document.getElementById("activationPopup");
                    popup.classList.remove("hidden");
                
                    const sendBtn = document.getElementById("sendActivation");
                    const resendBtn = document.getElementById("resendActivation");
                
                    sendBtn.onclick = function() {
                        const code = document.getElementById("activationCode").value;
                        fetch("/api/auth/activation/" + data.user_id, {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({
                                activation_code: code,
                                user_key: data.user_key,
                                csrf_token: data.csrf_token,
                                user_id: data.user_id
                            })
                        })
                        .then(res => res.json())
                        .then(res => {
                            if (res.success) {
                                showToast(res.message || "Kích hoạt thành công!");
                                
                                popup.classList.add("hidden");
                                
                                const tabAfterLogin = document.getElementById('tab-login');
                                const tabAfterRegister = document.getElementById('tab-register');
                                const contentAfterLogin = document.getElementById('content-login');
                                const contentAfterRegister = document.getElementById('content-register');
                            
                                function activateTab(tab, content, otherTab, otherContent) {
                                    content.classList.remove('hidden');
                                    otherContent.classList.add('hidden');
                                    
                                    tab.classList.add('border-primary', 'text-primary');
                                    tab.classList.remove('border-transparent', 'text-white');
                            
                                    otherTab.classList.remove('border-primary', 'text-primary');
                                    otherTab.classList.add('border-transparent', 'text-white');
                                }
                                document.getElementById('auth-popup').classList.remove('hidden');
                                activateTab(tabAfterLogin, contentAfterLogin, tabAfterRegister, contentAfterRegister);
                            } else {
                                showToast(res.message || "Mã không hợp lệ", 'error');
                            }
                        });
                    };
                
                    resendBtn.onclick = function() {
                        fetch("/api/auth/activation/" + data.user_id, {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({
                                activation_resend: 1,
                                csrf_token: data.csrf_token,
                                csrf_token: data.csrf_token,
                                user_id: data.user_id
                            })
                        })
                        .then(res => res.json())
                        .then(res => {
                            showToast(res.message || "Đã gửi lại mã!");
                        });
                    };
                }
    
            });
        </script>
    </script>
        
        <?php endif; ?>
        <script>
            const reportBtn = document.getElementById('report-btn');
            const reportModal = document.getElementById('report-modal');
            const closeModalButtons = document.querySelectorAll('.close-modal');
            
            // Open VIP request modal
            reportBtn.addEventListener('click', () => {
                reportModal.classList.remove('hidden');
            });
            
            closeModalButtons.forEach(button => {
                button.addEventListener('click', () => {
                    reportModal.classList.add('hidden');
                });
            });
            
            reportModal.addEventListener('click', function (e) {
              if (!document.getElementById('modalContent').contains(e.target)) {
                reportModal.classList.add('hidden');
              }
            });
            
            document.addEventListener('keydown', function (e) {
              if (e.key === 'Escape') {
                reportModal.classList.add('hidden');
              }
            });
        </script>
        
        <script>
            //thông báo toast
            function showToast(message, type = 'success') {
                const existingToasts = document.querySelectorAll('.toast-notification');
                const toastCount = existingToasts.length;
            
                const topOffset = 16 + (toastCount * 56);
            
                const toast = document.createElement('div');
                toast.className = `toast-notification fixed right-4 bg-green-900 text-green-100 px-6 py-3 rounded-md shadow-lg flex items-center space-x-2 opacity-0 transition-opacity duration-500`;
                toast.style.top = `${topOffset}px`;
                toast.style.zIndex = 1000;
            
                const icon = document.createElement('i');
                icon.classList.add('fas');
            
                const closeIcon = document.createElement('i');
                closeIcon.classList.add('fas', 'fa-times');
            
                // Xử lý theo type
                if (type === 'error') {
                    toast.classList.remove('bg-green-900', 'text-green-100');
                    toast.classList.add('bg-red-900', 'text-red-100');
                    icon.classList.add('fa-times-circle', 'text-red-300');
                    closeIcon.classList.add('text-red-300');
                } else if (type === 'info') {
                    toast.classList.remove('bg-green-900', 'text-green-100');
                    toast.classList.add('bg-blue-500', 'text-blue-100');
                    icon.classList.add('fa-info-circle', 'text-blue-300');
                    closeIcon.classList.add('text-blue-300');
                } else {
                    icon.classList.add('fa-check-circle', 'text-green-300');
                    closeIcon.classList.add('text-green-300');
                }
            
                const messageSpan = document.createElement('span');
                messageSpan.innerHTML = message;
            
                const closeBtn = document.createElement('button');
                closeBtn.className = 'ml-4 hover:text-white focus:outline-none';
                closeBtn.appendChild(closeIcon);
                closeBtn.addEventListener('click', () => removeToast(toast));
            
                toast.appendChild(icon);
                toast.appendChild(messageSpan);
                toast.appendChild(closeBtn);
            
                document.body.appendChild(toast);
            
                setTimeout(() => {
                    toast.classList.remove('opacity-0');
                    toast.classList.add('opacity-100');
                }, 10);
            
                setTimeout(() => removeToast(toast), 5000);
            }
        
            function removeToast(toast) {
                toast.classList.remove('opacity-100');
                toast.classList.add('opacity-0');
                setTimeout(() => toast.remove(), 500);
            }
        </script>
        
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('report-form');
                const modal = document.getElementById('report-modal');
                const modalContent = document.getElementById('modalContent');
                const reasonSelect = document.getElementById('report-reason');
                const textarea = form.querySelector('textarea[name="content"]');
                const closeModalButtons = document.querySelectorAll('.close-modal');
            
                // Nút đóng toast
                document.addEventListener("DOMContentLoaded", () => {
                    const toast = document.getElementById("success-toast");
                    const closeToast = document.getElementById("close-toast");
        
                    if (closeToast && toast) {
                        closeToast.addEventListener("click", () => {
                            toast.classList.remove("translate-y-0", "opacity-100");
                            toast.classList.add("translate-y-20", "opacity-0", "pointer-events-none");
                        });
                    }
                });
            
              form.addEventListener('submit', function (e) {
                e.preventDefault();
            
                const reason = reasonSelect.value;
                const description = textarea.value.trim();
            
                if (!reason || reason === '0') {
                  showToast('Vui lòng chọn lý do báo lỗi.', 'error');
                  reasonSelect.focus();
                  return;
                }
            
            
                // Submit qua AJAX
                fetch('<?= base_url('api/manga/report')?>?reason=' + reason + '&description=' + description + '&slug=<?= $details['slug']; ?>&chapter=<?= $chapter_number; ?>', {
                  method: 'GET'
                })
                .then(res => res.json())
                .then(data => {
                  if (data.success) {
                    showToast('Báo lỗi đã được gửi thành công!');
                    form.reset();
                    modal.classList.add('hidden');
                  } else {
                    showToast(data.message || 'Có lỗi xảy ra khi gửi báo lỗi.', 'error');
                  }
                })
                .catch(() => {
                  showToast('Không thể kết nối máy chủ. Vui lòng thử lại.', 'error');
                });
              });
            
              closeModalButtons.forEach(button => {
                button.addEventListener('click', () => {
                  modal.classList.add('hidden');
                });
              });
            
              document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                  modal.classList.add('hidden');
                }
              });
            
              modal.addEventListener('click', e => {
                if (!modalContent.contains(e.target)) {
                  modal.classList.add('hidden');
                }
              });
            });
        </script>
        
        <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
        <script>
            let swiperInstance = null;
            let autoFlipInterval = null;
            
            // Cập nhật thanh tiến độ
            function updateProgress(index, total) {
              const percent = ((index + 1) / total) * 100;
              document.getElementById('progress-bar').style.left = '0%';
              document.getElementById('progress-bar').style.right = `${100 - percent}%`;
              document.getElementById('progress-thumb').style.left = `${percent}%`;
            
              // Cập nhật số đếm
              document.getElementById('slide-counter').textContent = `Trang ${index + 1} / ${total}`;
            }
            
            document.addEventListener('DOMContentLoaded', function() {
                // Xử lý chuyển layout
                document.querySelectorAll('.layout-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const layout = btn.dataset.layout;
                
                        // Cập nhật nút active
                        document.querySelectorAll('.layout-btn').forEach(b => b.classList.remove('active', 'bg-primary', 'text-gray-100'));
                        btn.classList.add('active', 'bg-primary', 'text-gray-100');
                
                        const imageWrapper = document.getElementById('image-wrapper');
                        const swiperWrapper = document.getElementById('swiper-wrapper');
                
                        if (layout === 'vertical') {
                            imageWrapper.classList.remove('hidden');
                            swiperWrapper.classList.add('hidden');
                
                            if (swiperInstance) {
                                swiperInstance.destroy(true, true);
                                swiperInstance = null;
                            }
                        } else {
                            imageWrapper.classList.add('hidden');
                            swiperWrapper.classList.remove('hidden');
                
                            const images = imageWrapper.querySelectorAll('img');
                            const swiperInner = swiperWrapper.querySelector('.swiper-wrapper');
                            swiperInner.innerHTML = '';
                
                            for (let i = 0; i < images.length; i += layout === 'double' ? 2 : 1) {
                                const slide = document.createElement('div');
                            
                                if (layout === 'double') {
                                    slide.className = 'swiper-slide flex gap-2 justify-center items-start px-2'; // giữ ảnh gần nhau
                            
                                    const img1 = images[i]?.cloneNode();
                                    const img2 = images[i + 1]?.cloneNode();
                            
                                    if (img1) {
                                        img1.classList.add('w-1/2', 'object-contain', 'h-auto');
                                    }
                            
                                    if (img2) {
                                        img2.classList.add('w-1/2', 'object-contain', 'h-auto');
                                    }
                            
                                    slide.append(img1 || '', img2 || '');
                                } else {
                                    slide.className = 'swiper-slide flex justify-center';
                                    const single = images[i].cloneNode();
                                    single.classList.add('w-full', 'object-contain', 'h-auto'); // nếu muốn
                                    slide.append(single);
                                }
                            
                                swiperInner.appendChild(slide);
                            }
                
                
                            swiperInstance = new Swiper('.mySwiper', {
                                loop: false,
                                slidesPerView: 1,
                                spaceBetween: 10,
                                centeredSlides: false,
                                navigation: {
                                    nextEl: '.swiper-button-next',
                                    prevEl: '.swiper-button-prev',
                                },
                                on: {
                                    slideChange: () => {
                                        updateProgress(swiperInstance.activeIndex, swiperInstance.slides.length);
                                    },
                                },
                            });
                
                            updateProgress(swiperInstance.activeIndex, swiperInstance.slides.length);
                        }
                    });
                });
            });
            
            // Auto flip
            document.getElementById('auto-flip-btn')?.addEventListener('click', function () {
                const btn = this;
            
                if (!swiperInstance) return;
            
                if (autoFlipInterval) {
                    clearInterval(autoFlipInterval);
                    autoFlipInterval = null;
                    btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-play h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg> Tự động`;
                } else {
                    autoFlipInterval = setInterval(() => {
                        if (swiperInstance.isEnd) {
                            clearInterval(autoFlipInterval);
                            autoFlipInterval = null;
                            btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-play h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg> Tự động`;
                            return;
                        }
                        swiperInstance.slideNext();
                    }, 5000); // 2.5s mỗi slide
            
                    btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="lucide lucide-pause h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="6" y1="4" x2="6" y2="20" /><line x1="18" y1="4" x2="18" y2="20" /></svg> Dừng`;
                }
            });
        </script>
    </body>
</html>