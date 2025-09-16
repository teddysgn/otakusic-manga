<?php

namespace System\Libraries;

?>


<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-semibold text-dark mt-6"><?= $props['title'] ?></h2>
    <?php if($props['show_read_more']): ?>
        <a href="<?= $props['link'] ?>" class="text-dark hover:text-primary">Xem thêm</a>
    <?php endif; ?>
</div>
<div id="layout-grid" class="transition-all duration-300 ease-in-out grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 xl:grid-cols-8 gap-4 relative">
    <?php if(!empty($mangas['data'])): ?>
        <?php foreach ($mangas['data'] as $manga): ?>
            <a href="<?= manga_detail($manga['slug']); ?>" role="group" class="card-wrapper group cursor-pointer relative bg-[linear-gradient(to_bottom_right,_#000000,_#f472b6)] border border-dark hover:border-primary rounded-xl" id="manga-<?= $manga['id']; ?>" title="<?= htmlspecialchars($manga['name']); ?>">
                <div class="group p-3">
                  <div class="card-img relative aspect-[2/3]">
                    <img class="relative rounded-md h-full w-full" src="<?= manga_image($manga['thumb_url'], $manga['slug']); ?>" alt="<?= htmlspecialchars($manga['name']); ?>" loading="lazy" title="<?= htmlspecialchars($manga['name']); ?>" draggable="false" oncontextmenu="return false;">
                    <?php if($manga['created_role'] == 'translator' || $manga['created_role'] == 'creator'): ?>
                        <span class="absolute top-1 left-1 px-2 py-1 bg-red-600 text-white text-xs font-semibold rounded">Mới</span>
                    <?php endif; ?>
                    <?php if($props['is_saved'] == true): ?>
                      <button class="absolute top-1 right-1 z-10 text-white bg-primary rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold remove-manga" data-id="<?= $manga['id']; ?>" title="Xóa">
                          &times;
                      </button>
                    <?php endif; ?>

                    <div class="absolute bottom-0 flex justify-center w-full gap-0.5">
                      <span class="px-2 py-1 text-textprimary font-normal text-xs bg-primary rounded-t-md">Chapter: <?= htmlspecialchars($manga['latest_chapter']); ?></span>
                    </div>
                    <div class="absolute w-full h-full inset-0 bg-black/20 opacity-0 hover:opacity-100"></div>
                  </div>
                </div>
          
                <!-- Tooltip -->
                <div class="px-3 pb-2">
                     <h4 class="text-white line-clamp-2 min-h-12 max-w-96 hover:text-primary"><?= htmlspecialchars($manga['name']); ?></h4>
                     
                     <div class="flex items-center justify-between mt-1">
                        <span class="text-primary">
                            <i class="fa-solid fa-eye"></i>
                            <span class="text-xs text-white ml-1"><?= number_format($manga['view_fake']); ?></span>
                        </span>
                        
                        <span class="text-yellow-400">
                            <i class="fas fa-star"></i>
                            <span class="text-xs text-white ml-1"><?= $manga['rating']; ?></span>
                        </span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php if(empty($mangas['data'])): ?>
<div class="flex items-center space-x-2 border-l-4 border-pink-500 bg-pink-50 p-4 rounded-md">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-pink-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
    <p class="text-pink-700 font-medium">Hiện tại đang cập nhật</p>
</div>
<?php endif; ?>

<div id="layout-list" class="hidden transition-all duration-300">
    <?php if (!empty($mangas['data'])): ?>
        <div class="flex flex-col lg:grid lg:grid-cols-2 gap-4">
            <?php foreach ($mangas['data'] as $manga): ?>
                    <div class="flex relative gap-4 items-start card-wrapper group bg-[linear-gradient(to_bottom_right,_#000000,_#f472b6)] rounded-xl p-3">
                    <a href="<?= manga_detail($manga['slug']); ?>" title="<?= htmlspecialchars($manga['name']); ?>">
                        <img  
                            src="<?= manga_image($manga['thumb_url'], $manga['slug']); ?>" 
                            alt="<?= htmlspecialchars($manga['name']); ?>" 
                            class="w-48 aspect-[2/3] rounded-md object-cover shrink-0" 
                            loading="lazy"
                            draggable="false" oncontextmenu="return false;"
                        >
                        
                    </a>
                    <?php if($manga['created_role'] == 'translator' || $manga['created_role'] == 'creator'): ?>
                        <span class="absolute top-4 left-4 px-2 py-1 bg-red-600 text-white text-xs font-semibold rounded">Mới</span>
                    <?php endif; ?>
                
                    <div class="flex flex-col justify-between flex-1">
                        <a href="<?= manga_detail($manga['slug']); ?>" title="<?= htmlspecialchars($manga['name']); ?>">
                            <h4 class="text-white text-lg font-semibold hover:text-primary line-clamp-3"><?= htmlspecialchars($manga['name']); ?></h4>
                        </a>
                        <p class="text-white text-sm"><span class="text-primary">Lượt đọc:</span> <?= number_format($manga['view_fake']); ?></p>
                        <p class="text-white text-sm"><span class="text-primary">Đánh giá:</span> <?= $manga['rating']; ?>/5.0 <i class="fas fa-star text-yellow-400"></i></p>
                        <p class="text-white text-sm"><span class="text-primary">Cập nhật:</span> <?= date('d.m.Y', strtotime($manga['updated_at'])); ?></p>
                
                        <div class="flex gap-2 flex-wrap items-center text-textprimary my-2">
                            <?php 
                                $categories_manga = explode(', ', htmlspecialchars($manga['categories']));
                                $categories_slug = explode(', ', htmlspecialchars($manga['slug_categories']));
                                $result = [];
                                foreach ($categories_slug as $i => $slug) {
                                    $result[] = [
                                        'slug' => $slug,
                                        'name' => $categories_manga[$i]
                                    ];
                                }
                            ?>
                            <?php foreach ($result as $category): ?>
                                <a href="<?= cat_url(htmlspecialchars(trim($category['slug'])))?>" class="bg-primary/50 text-white px-2 py-1 rounded-lg text-sm hover:bg-primary/80 hover:text-white transition">
                                    <?= htmlspecialchars(trim($category['name'])); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                
                        <a href="<?= chapter_url('manga', $manga['slug'], 1)?>" class="mt-2 px-4 py-1 bg-primary text-white rounded-md w-32 text-center hover:bg-transparent border border-primary">Đọc liền</a>
                        <a href="<?= manga_detail($manga['slug']); ?>" class="mt-2 px-4 py-1 border border-gray-600 bg-gray-500 text-white rounded-md w-32 text-center hover:bg-gray-600">Chi tiết</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>



<?php
if($props['show_pagination']){
    if ($mangas['is_next'] || $props['paged'] > 1) {
    Render::block(
        'pagination',
        [
            'data'          => [
                'paged'     => $props['paged'],
                'is_next'   => $mangas['is_next'],
                'slug'      => $props['slug_pagination']
            ]
        ]
    );
}
}

?>
