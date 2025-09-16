<?php
    namespace System\Libraries;
    
    $user = $user;
?>
<header class="bg-secondary shadow-sm z-10 sticky top-0">
    <div class="flex items-center justify-between h-16 px-4">
        <div class="flex items-center space-x-4">
            <button class="text-gray-600 focus:outline-none" id="toggle-sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <?php if($user['role'] == 'admin' || $user['role'] == 'creator' ): ?>
                <?php if(isset($props['totalMangas'])): ?>
                    <div class="overflow-hidden rounded-xl bg-pink-100 py-2 px-4 text-pink-600 shadow-md ">
                        <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                            <div class="flex items-center">
                                <div>
                                    <span>A: <span class="max-w-2xl font-semibold"><?= number_format($props['totalMangas']); ?></p></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if(isset($props['totalMangas'])): ?>
                <div class="overflow-hidden rounded-xl bg-pink-100 py-2 px-4 text-pink-600 shadow-md ">
                    <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                        <div class="flex items-center">
                            <div>
                                <span>D: <span class="max-w-2xl font-semibold"><?= number_format($props['updatedToday']); ?></p></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if(isset($props['totalMangas'])): ?>
                <div class="overflow-hidden rounded-xl bg-pink-100 py-2 px-4 text-pink-600 shadow-md ">
                    <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                        <div class="flex items-center">
                            <div>
                                <span>W: <span class="max-w-2xl font-semibold"><?= number_format($props['updatedWeek']); ?></p></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if(isset($props['totalMangas'])): ?>
                <div class="overflow-hidden rounded-xl bg-pink-100 py-2 px-4 text-pink-600 shadow-md ">
                    <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                        <div class="flex items-center">
                            <div>
                                <span>M: <span class="max-w-2xl font-semibold"><?= number_format($props['updatedMonth']); ?></p></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="flex items-center space-x-3">
            <span class="text-gray-100 font-medium hidden sm:inline"><?= $user['fullname']?></span>
            <div class="relative">
                <img src="/public/uploads/user/<?= $user['avatar']?>" alt="Admin" class="w-10 h-10 rounded-full object-cover cursor-pointer" id="profile-menu-button">
                <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 hidden" id="profile-menu">
                    <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Hồ sơ</a>
                    <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Cài đặt</a>
                    <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>
</header>