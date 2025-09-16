<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;

class CrawlController extends BaseController
{
    protected $slug = 'crawl';
    protected $mangaModel;
    protected $chapterModel;
    protected $userContentModel;

    public function __construct()
    {
        load_helpers(['backend']);
        $this->mangaModel       = new PostsModel('manga');
        $this->chapterModel     = new PostsModel('chapters');
        $this->userContentModel = new PostsModel('user_content');
    }

    public function notification($paged = 1)
    {
        $fields = '*';
        $limit  = 1000;
        $where  = 'DATE(updated_at) = ?';
        $params = [date('Y-m-d')];
    
        // Danh sách chapter mới hôm nay
        $chapters = $this->chapterModel->ListsFields($fields, $where, $params, 'CAST(chapter_name AS DECIMAL(10,2)) DESC', 1, 10000);
    
        // Danh sách manga được cập nhật hôm nay
        $mangas = $this->mangaModel->ListsFields($fields, $where, $params, 'updated_at DESC', 1, $limit);
        // Danh sách manga mà người dùng đã lưu
        $userContents = $this->userContentModel->ListsFields($fields, "type = ? AND manga_id <> ?", ['saved', ''], 'user_id DESC', 1, $limit);
    
        // Gom manga_id theo user_id
        $userSavedMap = [];
        if (!empty($userContents['data'])) {
            foreach ($userContents['data'] as $saved) {
                $userSavedMap[$saved['user_id']][] = $saved['manga_id'];
             }
        }
    
        // Lặp qua từng user
        if (!empty($userSavedMap)) {
            foreach ($userSavedMap as $user_id => $saved_manga_ids) {
                if (!empty($mangas['data'])) {
                    foreach ($mangas['data'] as $manga) {
                        $manga_id = $manga['id'];
            
                        if (in_array($manga_id, $saved_manga_ids)) {
                            $manga_name  = $manga['name'];
                            $manga_slug  = $manga['slug'];
                            $manga_thumb = $manga['thumb_url'];
            
                            // Gom các chapter mới trong hôm nay
                            $chapter_names = [];
                            foreach ($chapters['data'] as $chapter) {
                                if ($chapter['manga_id'] == $manga_id) {
                                    $chapter_names[] = $chapter['chapter_name'];
                                }
                            }
                            
                            if (!empty($chapter_names)) {
                                $chapter_list = implode(', ', $chapter_names);
                                $message = "Truyện '{$manga_name}' đã có chương mới: {$chapter_list}";
                                $this->saveNotification($user_id, $manga_name, $manga_slug, $manga_thumb, $message);
                            }
                        }
                    }
                }
            }
        }
        redirect(admin_url('crawl'));
    }

    
    private function saveNotification($user_id, $manga_name, $manga_slug, $manga_thumb, $message) {
        $notificationModel = new PostsModel('notifications');
        $today = date("Y-m-d");
        $checkExist = $notificationModel->ListsFields('*', "user_id = ? AND manga_slug = ? AND DATE(created_at) = ?", [$user_id, $manga_slug, $today], 1, 1);
        if(empty($checkExist['data'])){
            $notificationModel->addPost('otakusic_notifications', [
                'type' => 'new_chapter',
                'user_id' => $user_id,
                'message' => $message,
                'manga_name' => $manga_name,
                'manga_slug' => $manga_slug,
                'manga_thumb' => $manga_thumb,
                'created_at' => date('Y-m-d H:i:s'),
                'is_read' => 0
            ]);
        }
    }
    
    public function index($paged = 1)
    {
        echo Render::html('Backend/crawl_index', $this->data);
    }
    
    public function single($paged = 1)
    {
        echo Render::html('Backend/crawl_single', $this->data);
    }
    
    public function multiple($paged = 1)
    {
        echo Render::html('Backend/crawl_multiple', $this->data);
    }
    
    public function slug($paged = 1)
    {
        echo Render::html('Backend/crawl_slug', $this->data);
    }
}
