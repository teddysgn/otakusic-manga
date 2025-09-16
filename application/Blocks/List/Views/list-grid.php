<?php

namespace System\Libraries;

?>
<style>
  .tooltip-left {
  left: 0 !important;
  transform: none;
}
.tooltip-right {
  right: 0 !important;
  left: auto !important;
  transform: none;
}
.tooltip.tooltip-top {
  bottom: 30% !important;
  top: auto !important;
  margin-bottom: 10px; /* khoảng cách so với phần tử gốc */
}

.tooltip.tooltip-bottom {
  top: 0 !important;
  bottom: auto !important;
  margin-bottom: 10px; /* khoảng cách so với phần tử gốc */
}

</style>
<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-semibold text-dark"><?= $props['title'] ?></h2>
    <?php if($props['show_read_more']): ?>
        <a href="<?= $props['link'] ?>" class="text-dark hover:text-primary">Xem thêm</a>
    <?php endif; ?>
</div>
<div id="layout-grid" class="transition-all duration-300 ease-in-out grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 xl:grid-cols-8 gap-4">
    <?php if(!empty($mangas['data'])): ?>
        <?php foreach ($mangas['data'] as $manga): ?>
            <a href="<?= manga_detail($manga['slug']); ?>" role="group" class="card-wrapper group cursor-pointer relative bg-[linear-gradient(to_bottom_right,_#000000,_#f472b6)] border border-white hover:border-primary transition-all rounded-xl" title="<?= htmlspecialchars($manga['name']); ?>">
                <div class="group p-3">
                  <div class="card-img relative aspect-[2/3]">
                    <img class="relative rounded-md h-full w-full" src="<?= manga_image($manga['thumb_url'], $manga['slug']); ?>" alt="<?= htmlspecialchars($manga['name']); ?>" loading="lazy" draggable="false" oncontextmenu="return false;">
                     <?php if($manga['created_role'] == 'translator' || $manga['created_role'] == 'creator'): ?>
                        <span class="absolute top-1 left-1 px-2 py-1 bg-red-600 text-white text-xs font-semibold rounded">Mới</span>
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
                            <span class="text-xs text-gray-100 ml-1"><?= number_format($manga['view_fake']); ?></span>
                        </span>
                        
                        <span class="text-yellow-400">
                            <i class="fas fa-star"></i>
                            <span class="text-xs text-gray-100 ml-1"><?= $manga['rating']; ?></span>
                        </span>
                    </div>
                </div>
          </a>
        <?php endforeach; ?>
   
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