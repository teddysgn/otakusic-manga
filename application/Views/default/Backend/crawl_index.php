<?php
    namespace System\Libraries;
    ?>
<!DOCTYPE html>
<html lang="en">
    <?php
        Render::block('head', ['layout' => 'backend', 'title' => "Crawl truyện"]);
        ?>
    <body class="bg-secondary-dark font-sans">
        <!-- Sidebar -->
        <?php
            Render::block('sidebar', ['layout' => 'default', 'active' => 'crawl']);
            ?>
        <!-- Main Content -->
        <div id="main-content" class="transition-all duration-300 ease-in-out md:ml-64 ml-0">
            <!-- Main Content Area -->
            <main class="p-4 sm:p-6 overflow-x-hidden">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-100">Quản lý Crawl truyện</h1>
                </div>
                <!-- Manga Management -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
                    <a href="<?= admin_url('crawl/single'); ?>">
                        <div class="stats-card bg-secondary-dark rounded-2xl shadow-sm border border-primary p-6 hover:bg-pink-500 transition-all">
                            <div class="flex items-center justify-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-100">Single</p>
                                </div>
                            </div>
                        </div>
                    </a>
                    <a href="<?= admin_url('crawl/multiple'); ?>">
                        <div class="stats-card bg-secondary-dark rounded-2xl shadow-sm border border-primary p-6 hover:bg-pink-500 transition-all">
                            <div class="flex items-center justify-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-100">Multiple</p>
                                </div>
                            </div>
                        </div>
                    </a>
                    <a href="<?= admin_url('crawl/slug'); ?>">
                        <div class="stats-card bg-secondary-dark rounded-2xl shadow-sm border border-primary p-6 hover:bg-pink-500 transition-all">
                            <div class="flex items-center justify-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-100">List Slug</p>
                                </div>
                            </div>
                        </div>
                    </a>
                    <a href="<?= admin_url('crawl/notification'); ?>">
                        <div class="stats-card bg-secondary-dark rounded-2xl shadow-sm border border-primary p-6 hover:bg-pink-500 transition-all">
                            <div class="flex items-center justify-center">
                                <div>
                                    <p class="text-sm font-medium text-gray-100">Notification</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </main>
        </div>
    </body>
</html>