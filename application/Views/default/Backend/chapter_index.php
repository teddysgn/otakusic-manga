<?php
    namespace System\Libraries;
    ?>
<!DOCTYPE html>
<html lang="en">
    <?php
        Render::block('head', ['layout' => 'backend', 'title' => $title]);
        ?>
    <body class="bg-secondary-dark font-sans">
        <!-- Sidebar -->
        <?php
            Render::block('sidebar', ['layout' => 'default', 'active' => 'manga']);
            ?>
        <!-- Main Content -->
        <div id="main-content" class="transition-all duration-300 ease-in-out md:ml-64 ml-0">
            <!-- Header -->
            <?php
                Render::block('header', [
                    'layout' => 'backend', 
                    'totalMangas' => $totalMangas, 
                    'updatedToday' => $updatedToday,
                    'updatedWeek' => $updatedWeek,
                    'updatedMonth' => $updatedMonth,
                    ]
                );
            ?>
            <!-- Main Content Area -->
            <main class="p-4 sm:p-6 overflow-x-hidden">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-100">Quản lý chương</h1>
                    <p class="text-gray-400">Truyện này có tổng cộng <span class="text-primary font-bold"><?= number_format($totalChapters); ?></span> chương </p>
                </div>
                <!-- Thông tin truyện  -->
                <table class="min-w-full divide-y divide-gray-700">
                    <thead class="bg-secondary-light">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Hình
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <div class="flex items-center cursor-pointer">
                                    Tên truyện
                                </div>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Thể loại
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Chapter
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Hoàn thành
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                View
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Trạng thái
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-secondary divide-y divide-gray-700">
                        <!-- Manga Item 1 -->
                        <tr class="bg-secondary-light">
                            <td class="px-6 py-4 ">
                                <img src="<?= manga_image($manga['thumb_url'], $manga['slug']);?>" alt="<?= htmlspecialchars($manga['name']); ?>" class="w-32 object-cover rounded">
                            </td>
                            <td class="px-6 py-4 ">
                                <div class="text-sm font-medium text-gray-200"><?= htmlspecialchars($manga['name']); ?></div>
                            </td>
                            <td class="px-6 py-4 ">
                                <?php $cates = explode(', ', htmlspecialchars($manga['categories'])); ?>
                                <?php foreach($cates as $category) :?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-primary">
                                <?= htmlspecialchars($category); ?>
                                </span>
                                <?php endforeach; ?>
                            </td>
                            <td class="px-6 py-4 ">
                                <div class="text-sm font-medium text-gray-200"><?= htmlspecialchars($manga['latest_chapter']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <?php
                                    $class = $manga['finish'] == 'completed' ? 'bg-green-100 text-green-500' : 'bg-red-100 text-red-500';
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $class; ?>">
                                    <?= ucfirst(htmlspecialchars($manga['finish'])); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 ">
                                <div class="text-sm font-medium text-gray-200"><?= number_format($manga['view_fake']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <?php
                                    $class = $manga['status'] == 'active' ? 'bg-green-100 text-green-500' : 'bg-red-100 text-red-500';
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $class; ?>">
                                    <?= ucfirst(htmlspecialchars($manga['status'])); ?>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <!-- Chapter Management -->
                <div class="bg-secondary rounded-lg shadow-md overflow-hidden">
                    <form action="<?= $slug ?>" method="GET">
                        <!-- Table Controls -->
                        <div class="p-4 border-b border-gray-700 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                            <div class="relative w-full md:w-64">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                                <input name="q" value="<?= htmlspecialchars($keysearch); ?>" type="text" class="pl-10 pr-4 py-2 bg-secondary-light border border-gray-700 rounded-md w-full focus-ring text-gray-200" placeholder="Tìm kiếm chương...">
                            </div>
                            <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2 w-full md:w-auto">
                                <select name="sort" onchange="this.form.submit()" class="px-4 py-2 bg-secondary-light border border-gray-700 rounded-md focus-ring text-gray-200">
                                    <option value="">Sắp xếp</option>
                                    <option value="chapter_title ASC"  <?= ($_GET['sort'] ?? '') === 'chapter_title ASC'  ? 'selected' : '' ?>>Tên Chapter A–Z</option>
                                    <option value="chapter_name ASC"  <?= ($_GET['sort'] ?? '') === 'chapter_name ASC'  ? 'selected' : '' ?>>Chapter A-Z</option>
                                    <option value="chapter_name DESC"  <?= ($_GET['sort'] ?? '') === 'chapter_name DESC'  ? 'selected' : '' ?>>Chapter Z-A (Mặc định)</option>
                                    <option value="updated_at DESC" <?= ($_GET['sort'] ?? '') === 'updated_at DESC' ? 'selected' : '' ?>>Mới cập nhật</option>
                                </select>
                            </div>
                        </div>
                    </form>
                    
                    <?php
                    // Kiểm tra nếu có errors
                    if (Session::has_flash('error')) {
                        echo '<div class="flex justify-center">
                                  <div class="flex items-center bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg shadow-md w-full my-4" role="alert">
                                    <span class="text-xl mr-3">⚠️</span>
                                    <span class="flex-1"> ' . Session::flash('error') . ' </span>
                                    <button type="button" class="ml-4 text-red-600 hover:text-red-800 focus:outline-none" onclick="this.parentElement.remove()" aria-label="Close">
                                  &times;
                                </button>
                              </div>
                            </div>';
                        echo '';
                    }
                    
                    // Hoặc nếu chỉ là message thành công
                    if (Session::has_flash('success')) {
                        echo '<div class="flex justify-center">
                              <div class="flex items-center bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg shadow-md w-full my-4" role="alert">
                                <span class="flex-1"> ' . Session::flash('success') . ' </span>
                                <button type="button" class="ml-4 text-green-600 hover:text-green-800 focus:outline-none" onclick="this.parentElement.remove()" aria-label="Close">
                                  &times;
                                </button>
                              </div>
                            </div>';
                    }
                    ?>

                    <div class="p-4 border-b border-gray-700 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                        <button class="flex items-center justify-center px-4 py-2 bg-primary hover:bg-primary-dark text-white rounded-md transition-colors duration-200" id="add-manga-button">
                        <i class="fas fa-plus mr-2"></i>
                        <span>Thêm mới</span>
                        </button>
                    </div>
                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-700">
                            <thead class="bg-secondary-light">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Chapter
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center cursor-pointer">
                                            Tên Chapter
                                        </div>
                                    </th>
                                    <td class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Trạng thái
                                    </td>
                                    <td class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Hẹn giờ
                                    </td>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center cursor-pointer">
                                            Ngày cập nhật
                                        </div>
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center cursor-pointer">
                                            Link truyện
                                        </div>
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Thao tác
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-secondary divide-y divide-gray-700">
                                <!-- Manga Item 1 -->
                                <?php foreach($chapters['data'] as $chapter): ?>
                                <tr class="hover:bg-secondary-light">
                                    <td class="px-6 py-4 ">
                                        <div class="text-sm font-medium text-gray-200"><?= htmlspecialchars($chapter['chapter_name']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 ">
                                        <div class="text-sm font-medium text-gray-200"><?= htmlspecialchars($chapter['chapter_title']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                            $class = $chapter['status'] == 'active' ? 'bg-green-100 text-green-500' : 'bg-red-100 text-red-500';
                                        ?>
                                        <span data-id="<?= $chapter['status']?>-<?= $chapter['id']?>" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full cursor-pointer status-toggle <?= $class; ?>">
                                            <?= ucfirst(htmlspecialchars($chapter['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4  text-sm text-gray-300">
                                        <?= htmlspecialchars(date('H:i:s d/m/Y', strtotime($chapter['public_at']))); ?>
                                    </td>
                                    <td class="px-6 py-4  text-sm text-gray-300">
                                        <?= htmlspecialchars(date('H:i:s d/m/Y', strtotime($chapter['updated_at']))); ?>
                                    </td>
                                    <td class="px-6 py-4  text-sm text-gray-300">
                                        <a href="<?= chapter_url('manga', $manga['slug'], $chapter['chapter_slug'])?>?type=admin">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-xl bg-purple-100 text-primary">
                                        Đọc
                                        </span>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4  text-lg font-medium">
                                        <div class="flex space-x-2">
                                            <?php if(is_array(json_decode($chapter['api_url']))): ?>
                                                <button class="edit-btn text-yellow-500 hover:text-yellow-300" data-id="<?= htmlspecialchars($chapter['id']); ?>" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="delete-btn text-red-500 hover:text-red-300" data-id="<?= htmlspecialchars($chapter['id']); ?>" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-secondary px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                        <?php
                            if ($chapters['is_next'] || $paged > 1) {
                                Render::block(
                                    'pagination',
                                    [
                                        'layout'        => 'backend',
                                        'data'          => [
                                            'paged'     => $paged,
                                            'is_next'   => $chapters['is_next'],
                                            'slug'      => $slug
                                        ]
                                    ]
                                );
                            }
                            ?>
                    </div>
                </div>
            </main>
        </div>
        
        <!-- Flatpickr CSS -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        
        <!-- Flatpickr JS -->
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
        <!-- Add Manga Modal -->
        <div class="fixed inset-0 z-50 overflow-y-auto hidden" id="add-manga-modal">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-900 opacity-75"></div>
                </div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-secondary rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-secondary px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-200" id="modal-title">
                                    Thêm chương mới
                                </h3>
                                <div class="mt-4">
                                    <form id="add-manga-form" action="/admin/chapter/add" method="POST" enctype="multipart/form-data">
                                        <!-- Chapter number -->
                                        <div class="mb-4">
                                            <label for="chapter-name" class="block text-sm font-medium text-white text-start">
                                            Chương số
                                            </label>
                                            <input type="number" id="chapter-name" name="chapter_name" class="mt-1 block w-full p-2 bg-secondary-light border border-gray-700 rounded-md text-gray-200">
                                        </div>
                                        <!-- Chapter title -->
                                        <div class="mb-4">
                                            <label for="chapter-title" class="block text-sm font-medium text-white text-start">
                                            Tên chương
                                            </label>
                                            <input type="text" id="chapter-title" name="chapter_title" class="mt-1 block w-full p-2 bg-secondary-light border border-gray-700 rounded-md text-gray-200">
                                        </div>
                                        <?php if($user['role'] == 'creator' || $user['role'] == 'admin'): ?>
                                        <div class="mb-4">
                                            <label for="view" class="block text-sm font-medium text-white text-start">
                                            View
                                            </label>
                                            <input type="number" id="view" name="view" class="mt-1 block w-full p-2 bg-secondary-light border border-gray-700 rounded-md text-gray-200">
                                        </div>
                                        <?php endif; ?>
                                        <div class="mb-4">
                                          <label for="public_at" class="block text-sm font-medium text-white text-start">
                                            Hẹn giờ đăng (Bỏ trống nếu muốn đăng ngay)
                                          </label>
                                          <input 
                                            type="text" 
                                            id="public_at" 
                                            name="public_at" 
                                            class="mt-1 block w-full p-2 bg-secondary-light border border-gray-700 rounded-md text-gray-200"
                                            placeholder="dd/mm/yyyy hh:mm"
                                          >
                                        </div>

                                        
                                        
                                        <!-- File input -->
                                        <div class="mb-4">
                                            <label for="manga-images" class="block text-sm font-medium text-white text-start">
                                            Hình ảnh
                                            </label>
                                            <input type="file" id="manga-images" name="pictures[]" accept="image/*,.zip" multiple class="mt-1 block w-full text-gray-200
                                                file:py-2 file:px-4 file:rounded-md
                                                file:bg-primary file:text-white">
                                        </div>
                                        <!-- Existing images preview -->
                                        <div id="existing-images-preview"
                                            class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 mb-4"></div>
                                        <!-- New images preview -->
                                        <div id="images-preview"
                                            class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 mb-4"></div>
                                        <!-- Hidden fields -->
                                        <input type="hidden" name="manga_slug" value="<?= $manga['slug']; ?>">
                                        <input type="hidden" name="manga_id"   value="<?= $manga['id']; ?>">
                                        <!-- Đầu vào để track những existing images cần xóa -->
                                        <div id="to-delete-inputs"></div>
                                        <!-- Footer buttons -->
                                        <div class="flex justify-end space-x-2 mt-6">
                                            <button type="button"
                                                id="close-modal"
                                                class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-500">
                                            Hủy
                                            </button>
                                            <button type="submit"
                                                class="px-4 py-2 bg-primary text-white rounded-md hover:bg-primary-dark">
                                            Lưu
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Delete Confirmation Modal -->
        <div class="fixed inset-0 z-50 overflow-y-auto hidden" id="delete-modal">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-900 opacity-75"></div>
                </div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-secondary rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-secondary px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-exclamation-triangle text-red-1000"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-lg leading-6 font-medium text-gray-200" id="modal-title">
                                    Xóa Chapter
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-400">
                                        Bạn có chắc chắn muốn xóa Chapter này không?
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-secondary-light px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="button" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-500 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm" id="submit-delete-modal">
                        Xóa
                        </button>
                        <button type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-700 shadow-sm px-4 py-2 bg-secondary text-base font-medium text-gray-300 hover:bg-secondary-light focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm" id="close-delete-modal">
                        Hủy
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Success Toast -->
        <div class="fixed bottom-4 right-4 z-50 bg-green-900 text-green-100 px-6 py-3 rounded-md shadow-lg flex items-center space-x-2 transform translate-y-20 opacity-0 transition-all duration-500" id="success-toast">
            <i class="fas fa-check-circle text-green-300"></i>
            <span id="toast-message">Chapter saved successfully!</span>
            <button class="ml-4 text-green-300 hover:text-white focus:outline-none" id="close-toast">
            <i class="fas fa-times"></i>
            </button>
        </div>
        
        <script>
      flatpickr("#public_at", {
        enableTime: true,
        dateFormat: "d/m/Y H:i", // Hiển thị dd/mm/yyyy hh:mm
        time_24hr: true,
        altInput: true,
        altFormat: "d/m/Y H:i",
        defaultHour: 9
      });
    </script>

        
        <script>
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const toggleSidebarBtn = document.getElementById('toggle-sidebar');
            const closeSidebarBtn = document.getElementById('close-sidebar');
            
            let sidebarOpen = window.innerWidth >= 768;
            
            function updateSidebar() {
                if (sidebarOpen) {
                    sidebar.classList.remove('-translate-x-full');
                    if (window.innerWidth >= 768) {
                        mainContent.classList.add('md:ml-64');
                    }
                } else {
                    sidebar.classList.add('-translate-x-full');
                    if (window.innerWidth >= 768) {
                        mainContent.classList.remove('md:ml-64');
                    }
                }
            }
            
            function toggleSidebar() {
                sidebarOpen = !sidebarOpen;
                updateSidebar();
            }
            
            // On load
            document.addEventListener('DOMContentLoaded', () => {
                updateSidebar();
            });
            
            // Toggle sidebar
            toggleSidebarBtn?.addEventListener('click', toggleSidebar);
            closeSidebarBtn?.addEventListener('click', () => {
                sidebarOpen = false;
                updateSidebar();
            });
            
            // Responsive resize
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768) {
                    sidebarOpen = true;
                } else {
                    sidebarOpen = false;
                }
                updateSidebar();
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768 && !sidebarOpen) {
                    // Keep sidebar closed on desktop if user closed it
                    sidebar.classList.add('-translate-x-full', 'w-0');
                    sidebar.classList.remove('w-64');
                    mainContent.classList.add('ml-0');
                    mainContent.classList.remove('md:ml-64');
                }
            });
        </script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <!-- 1. Include iziToast CSS & JS -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css"/>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
        
        <!--Thư viện giải nén file .zip-->
        <script src="https://cdn.jsdelivr.net/npm/fflate/umd/index.js"></script>
        
        <!--Thư viện sắp xếp file -->
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
        
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const MAX_FILES = 60;
    let mode = 'add';
    let existingFiles = [], filesToDelete = [], selectedFiles = [];
    let currentMangaSlug = '', currentChapterSlug = '';

    const $modal = $('#add-manga-modal');
    const $form = $('#add-manga-form');
    const fileInput = $('#manga-images')[0];
    const $existDiv = $('#existing-images-preview');
    const $newDiv = $('#images-preview');
    const $delWrap = $('#to-delete-inputs');
    const $chapterName = $('#chapter-name');
    const $chapterTitle = $('#chapter-title');
    const $view = $('#view');
    const $chapterPublicAt = $('#public_at');

    let existingSortable = new Sortable($existDiv[0], {
        animation: 150,
        onEnd: updateExistingOrder
    });
    let newSortable = new Sortable($newDiv[0], {
        animation: 150,
        onEnd: updateNewOrder
    });

    function updateExistingOrder() {
        existingFiles = $existDiv.children().map(function () {
            return $(this).find('input[name="existing_images[]"]').val();
        }).get();
    }

    function updateNewOrder() {
        selectedFiles = $newDiv.children().map(function () {
            const src = $(this).find('img').attr('src');
            return selectedFiles.find(f => f._preview === src);
        }).get();
        syncInputFiles();
    }

    function syncInputFiles() {
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    }

    function makePreviewItem(src, onDelete, label, type, hiddenValue) {
        const $w = $('<div>').addClass('relative inline-block m-1 cursor-move');
        $('<img>').attr('src', src).addClass('w-28 h-28 object-cover rounded-md border').appendTo($w);
        $('<span>').text(type === 'existing' ? `#${label}` : label)
            .addClass('absolute bottom-0 left-0 bg-black bg-opacity-50 text-white text-xs px-1 rounded-br')
            .appendTo($w);
        $('<button type="button">×</button>').addClass('absolute top-0 right-0 m-1 bg-black bg-opacity-50 text-white rounded-full w-6 h-6 flex items-center justify-center hover:bg-opacity-75')
            .appendTo($w).on('click', function (e) {
                e.stopPropagation();
                onDelete();
            });
        if (hiddenValue) $('<input>').attr({ type: 'hidden', name: 'existing_images[]', value: hiddenValue }).appendTo($w);
        return $w;
    }

    function updateExistingPreview() {
        $existDiv.empty();
        $delWrap.empty();
        existingFiles.forEach((fname, idx) => {
            const url = `/public/uploads/chapter/${currentMangaSlug}/${currentChapterSlug}/${fname}`;
            const $item = makePreviewItem(url, () => {
                filesToDelete.push(fname);
                existingFiles = existingFiles.filter(f => f !== fname);
                updateExistingPreview();
            }, idx + 1, 'existing', fname);
            $existDiv.append($item);
        });
        filesToDelete.forEach(fname => {
            $('<input>').attr({ type: 'hidden', name: 'delete_images[]', value: fname }).appendTo($delWrap);
        });
    }

    function updateNewPreview() {
        $newDiv.empty();
        let promises = selectedFiles.map(file => {
            return new Promise(resolve => {
                if (file._preview) return resolve(file);
                const reader = new FileReader();
                reader.onload = e => {
                    file._preview = e.target.result;
                    resolve(file);
                };
                reader.readAsDataURL(file);
            });
        });
        Promise.all(promises).then(() => {
            selectedFiles.forEach(file => {
                const $item = makePreviewItem(file._preview, () => {
                    selectedFiles = selectedFiles.filter(f => f.uid !== file.uid);
                    syncInputFiles();
                    updateNewPreview();
                }, file.name, 'new');
                $newDiv.append($item);
            });
        });
    }

    function resetAll() {
        mode = 'add';
        existingFiles = [];
        filesToDelete = [];
        selectedFiles = [];
        currentMangaSlug = '';
        currentChapterSlug = '';
        syncInputFiles();
        $existDiv.empty();
        $newDiv.empty();
        $delWrap.empty();
        $form[0].reset();
        $form.attr('action', '<?= admin_url("chapter/add") ?>');
    }

    function naturalCompare(a, b) {
        const chunkify = t => (t.match(/(\d+|\D+)/g) || []).map(s =>
            /^\d+$/.test(s) ? parseInt(s, 10) : s.replace(/[^\w]/g, '').toLowerCase());
        const ac = chunkify(a), bc = chunkify(b);
        for (let i = 0; i < Math.max(ac.length, bc.length); i++) {
            if (ac[i] === undefined) return -1;
            if (bc[i] === undefined) return 1;
            if (ac[i] === bc[i]) continue;
            if (typeof ac[i] === "number" && typeof bc[i] === "number") return ac[i] - bc[i];
            return ("" + ac[i]).localeCompare("" + bc[i]);
        }
        return 0;
    }

    $('#add-manga-button').on('click', function () {
        resetAll();
        $modal.removeClass('hidden');
    });

    $(document).on('click', '.edit-btn', function () {
        resetAll();
        mode = 'edit';
        const chapterId = $(this).data('id');
        $modal.removeClass('hidden');
        $.getJSON(`<?= admin_url('chapter/get/') ?>${chapterId}`, data => {
            $form.attr('action', `<?= admin_url('chapter/edit/') ?>${chapterId}`);
            $chapterName.val(data.chapter_name);
            $chapterTitle.val(data.chapter_title);
            
            $chapterPublicAt.val(data.public_at);
            $chapterPublicAt.next("input").val(data.public_at);
            flatpickr("#public_at", {
                enableTime: true,
                dateFormat: "d/m/Y H:i",
                time_24hr: true,
                altInput: true,
                altFormat: "d/m/Y H:i",
                defaultHour: 9,
                defaultDate: data.public_at // ✅ lấy ngày từ database
            });
            $view.val(data.view);
            currentMangaSlug = data.manga_slug;
            currentChapterSlug = data.chapter_slug;
            $form.find('[name="manga_slug"]').val(currentMangaSlug);
            $form.find('[name="chapter_slug"]').val(currentChapterSlug);
            try { existingFiles = JSON.parse(data.api_url || '[]'); } catch { existingFiles = []; }
            updateExistingPreview();
        });
    });

    $('#close-modal').on('click', closeModalAndReset);
    $(document).on('keydown', e => { if (e.key === 'Escape') closeModalAndReset(); });
    $modal.on('click', e => {
        if (!$(e.target).closest('#add-manga-form').length && !$(e.target).closest('.delete-btn').length) {
            closeModalAndReset();
        }
    });
    function closeModalAndReset() {
        $modal.addClass('hidden');
        resetAll();
    }

    $('#manga-images').on('click', function () {
        this.value = null;
        selectedFiles = [];
    }).on('change', function () {
        const incoming = Array.from(this.files)
            .filter(f => f.type.startsWith('image/') || f.name.endsWith('.zip'))
            .map(f => {
                f.uid = `${f.name}_${f.size}_${f.lastModified}_${Date.now()}_${Math.random()}`;
                return f;
            });

        let zipFiles = incoming.filter(f => f.name.toLowerCase().endsWith('.zip'));
        let normalImages = incoming.filter(f => f.type.startsWith('image/'));

        normalImages.forEach(f => {
            if (selectedFiles.length < MAX_FILES && !selectedFiles.some(x => x.uid === f.uid)) {
                selectedFiles.push(f);
            }
        });

        zipFiles.forEach(zipFile => {
            const reader = new FileReader();
            reader.onload = e => {
                const uint8 = new Uint8Array(e.target.result);
                fflate.unzip(uint8, {
                    filter(file) {
                        return /\.(jpe?g|png|gif|webp)$/i.test(file.name);
                    }
                }, (err, data) => {
                    if (err) return alert("Không thể giải nén file zip.");
                    let extracted = [];
                    for (let [name, content] of Object.entries(data)) {
                        let mime = name.match(/\.jpe?g/i) ? 'image/jpeg' :
                            name.match(/\.png/i) ? 'image/png' :
                            name.match(/\.gif/i) ? 'image/gif' : 'image/webp';
                        let blob = new Blob([content], { type: mime });
                        let file = new File([blob], name, { type: mime, lastModified: Date.now() });
                        file.uid = `${name}_${blob.size}_${Date.now()}_${Math.random()}`;
                        extracted.push(file);
                    }
                    extracted.sort((a, b) => naturalCompare(a.name, b.name));
                    extracted.forEach(f => {
                        if (selectedFiles.length < MAX_FILES && !selectedFiles.some(x => x.uid === f.uid)) {
                            selectedFiles.push(f);
                        }
                    });
                    syncInputFiles();
                    updateNewPreview();
                });
            };
            reader.readAsArrayBuffer(zipFile);
        });

        syncInputFiles();
        updateNewPreview();
    });
});
</script>

        
        <!--Sttus -->
        <script>
            $(document).on('click', '.status-toggle', function () {
                const span = $(this);
                const dataId = span.data('id'); // ví dụ: "approved-123"
                const [currentStatus, id] = dataId.split('-');

                // Gửi AJAX để đổi trạng thái
                $.ajax({
                    url: '<?= admin_url("chapter/status/") ?>' + dataId, // Thay bằng URL phù hợp trong hệ thống bạn
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            const newStatus = response.status;
                            const newClass = newStatus === 'active'
                                ? 'bg-green-100 text-green-500'
                                : 'bg-red-100 text-red-500';

                            // Cập nhật text, class, data-id
                            span
                                .removeClass('bg-green-100 text-green-500 bg-red-100 text-red-500')
                                .addClass(newClass)
                                .text(newStatus.charAt(0).toUpperCase() + newStatus.slice(1))
                                .data('id', `${newStatus}-${id}`);

                            iziToast.success({
                                title: 'Thành công',
                                message: 'Trạng thái đã được cập nhật!',
                                position: 'topRight'
                            });
                        } else {
                            iziToast.error({
                                title: 'Lỗi',
                                message: 'Phản hồi không hợp lệ.',
                                position: 'topRight'
                            });
                        }
                    },
                    error: function () {
                        alert('Đổi trạng thái thất bại.');
                    }
                });
            });
        </script>

        
        <!-- Xóa -->
        <script>
            $(function(){
                let selectedId = null;
            
                // 1) Click nút Xóa → show modal, lưu ID
                $('.delete-btn').on('click', function(){
                    selectedId = $(this).data('id');
                    $('#delete-modal').removeClass('hidden');
                });
            
                // 2) Đóng modal
                $('#close-delete-modal').on('click', function(){
                    $('#delete-modal').addClass('hidden');
                    selectedId = null;
                });
            
                // 3) Confirm Xóa → AJAX
                $('#submit-delete-modal').on('click', function(){
                    if (!selectedId) return;
            
                    $.ajax({
                    url: '<?= admin_url("chapter/delete/") ?>' + selectedId,  // URL API
                    type: 'GET',       // hoặc 'POST' / 'DELETE' tùy API của bạn
                    dataType: 'json',
                    success: function(res){
                        if (res.success) {
                            // 1) đóng modal
                            $('#delete-modal').addClass('hidden');
                            // 2) remove dòng <tr> chứa nút vừa xóa
                            $('.delete-btn[data-id="'+selectedId+'"]')
                                .closest('tr')
                                .remove();
                            selectedId = null;
                            iziToast.success({
                                title: 'Thành công',
                                message: res.message || 'Đã lưu manga thành công.',
                                position: 'topRight'
                            });
                        } else {
                            iziToast.error({
                                title: 'Lỗi',
                                message: res.message || 'Xảy ra lỗi khi lưu.',
                                position: 'topRight'
                            });
                        }
                    },
                    error: function(xhr, status){
                        console.error(status, xhr.responseText);
                        alert('Lỗi kết nối đến server.');
                    }
                    });
                });
            });
        </script>
    </body>
</html>