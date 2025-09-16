<div class="slider-container mb-8">
    <div class="slider flex overflow-x-hidden w-full" id="slider">
        <?php foreach ($mangas['data'] as $manga): ?>
        <div class="min-w-full">
            <div class="relative h-[300px] md:h-[400px]">
                <img src="<?= manga_image($manga['thumb_url']); ?>" loading="lazy"
                    alt="<?= htmlspecialchars($manga['name']); ?>" class="w-full h-full object-cover">
                <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-dark p-6">
                    <h2 class="text-2xl md:text-3xl font-bold text-white"><?= htmlspecialchars($manga['name']); ?></h2>
                    <p class="text-gray-200 mt-2"><?= htmlspecialchars($manga['content']); ?></p>
                    <a href="<?= manga_detail($manga['slug']); ?>"
                        class="inline-block mt-4 px-6 py-2 bg-primary text-white rounded-full hover:bg-secondary transition">Đọc
                        ngay</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

    </div>
    <div class="slider-nav prev bg-black/50 p-2 rounded-full">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
    </div>
    <div class="slider-nav next bg-black/50 p-2 rounded-full">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </div>
    <div class="flex justify-center mt-4 space-x-2">
        <button class="w-3 h-3 rounded-full bg-gray-400 slider-dot active" data-index="0"></button>
        <button class="w-3 h-3 rounded-full bg-gray-400 slider-dot" data-index="1"></button>
        <button class="w-3 h-3 rounded-full bg-gray-400 slider-dot" data-index="2"></button>
    </div>
</div>