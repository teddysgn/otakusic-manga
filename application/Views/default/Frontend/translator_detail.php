<?php

namespace System\Libraries;

?>
<!DOCTYPE html>
<html lang="en">

<?php
    Render::block('head', [
        'layout' => 'default', 
        'title' => $title,
        'schema' => [
            'description'   => 'Web truyện tranh top 1 Việt Nam: tải siêu nhanh – không quảng cáo – không tính phí! Otakusic: nơi Otaku đọc, sáng tạo & kiếm tiền từ đam mê!',
            'image'         => '/public/uploads/logo/logo.png',
            'url'           => '',
            'type'          => 'website'
        ]
    ]);
?>
<body class="inset-0 bg-white z-0">
    <!-- Header -->
    <?php
    Render::block('header', ['layout' => 'default']);
    ?>

    <!-- Main Content -->
    <div class="mx-auto px-8 py-8">
        <div class="flex flex-col xl:flex-row gap-8">
            <!-- Left Column - Profile Info -->
            <div class="w-full xl:w-1/3">
                <!-- Profile Card -->
                <div class="bg-white/15 rounded-lg shadow-xl p-6 mb-6">
                    <div class="flex flex-col items-center">
                        <!-- Avatar with Frame -->
                        <div class="relative w-52 h-52 mb-4">
                            <?php
                                $avatar = !empty($user['avatar']) ? htmlspecialchars($user['avatar']) : 'default.jpg';
                            ?>
                            <img id="user-avatar"
                                    src="/public/uploads/user/<?= $avatar ?>"
                                    alt="<?= htmlspecialchars($user['fullname'] ?? 'user') ?>"
                                    class="absolute top-1/2 left-1/2 w-40 h-40 rounded-full -translate-x-1/2 -translate-y-1/2 object-cover z-20" />
                           
                        </div>

                        <!-- User Info -->
                        <h1 class="text-2xl font-bold mb-1 text-primary"><?php echo htmlspecialchars($user['fullname']); ?></h1>
                        
                        <p class="text-gray-600 mb-1">Ngày tham gia: <?php echo htmlspecialchars(date('d.m.Y', strtotime($user['created_at']))); ?></p>
                        
  

                        <!-- User Stats -->
                        <div class="grid grid-cols-2 gap-4 w-full text-center">
                            <div class="bg-dark-200 p-3 rounded-lg">
                                <p class="text-gray-600 text-sm">Tổng truyện</p>
                                <p class="font-bold text-lg text-dark"><?= number_format($user['count']); ?></p>
                            </div>
                            <div class="bg-dark-200 p-3 rounded-lg">
                                <p class="text-gray-600 text-sm">Tổng view</p>
                                <p class="font-bold text-lg text-dark"><?= number_format($user['view']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>

            <!-- Right Column - Tabs and Content -->
            <div class="w-full xl:w-2/3">
                <!-- Tab Content -->
                <div class="tab-content active" id="reading-history">
                    <div class="bg-white/15 rounded-lg shadow-xl p-6 mb-6">

                        <!-- Reading History Items -->
                        <?php
                        
                        Render::block(
                            'list',
                            [
                                'layout'          => 'list',
                                'fields'          => 'id, name, slug, thumb_url, latest_chapter, view_count, view_fake, slug_categories, status, created_role',
                                'where'           => 'created_by = ? AND created_role = ? AND status = ?',
                                'params'          => [$id, 'translator', 'active'],
                                'orderby'         => 'updated_at DESC',
                                'limit'           => 1000,
                                'title'           => 'Danh sách truyện',
                                'show_read_more'  => false,
                                'show_pagination' => false,
                                'show_list'       => false,
                            ]
                        );
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php
    Render::block('footer', ['layout' => 'default']);
    ?>

 


</body>

</html>