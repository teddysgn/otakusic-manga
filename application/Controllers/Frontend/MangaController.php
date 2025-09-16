<?php

namespace App\Controllers\Frontend;

use System\Core\BaseController;
use System\Libraries\Render;
use App\Models\PostsModel;
use App\Models\PostrelModel;
use App\Models\TermsModel;
use App\Models\UsersModel;
use System\Drivers\Cache\UriCache;
use System\Libraries\Session;

class MangaController extends BaseController
{
    protected $mangaModel;
    protected $chapterModel;
    protected $commentModel;
    protected $contentModel;
    protected $visitorModel;
    protected $usersModel;
    protected $ratingModel;
    protected $cache;
    protected $limit;
    protected $ip;
    protected $termModel;

    public function __construct()
    { 
        if (!headers_sent()) ob_start();
        $this->mangaModel       = new PostsModel('manga');
        $this->visitorModel     = new PostsModel('visitors');
        $this->ratingModel      = new PostsModel('rating');
        $this->chapterModel     = new PostsModel('chapters');
        $this->commentModel     = new PostsModel('comments');
        $this->contentModel     = new PostsModel('user_content');
        $this->termModel        = new TermsModel();
        $this->usersModel       = new UsersModel();
        load_helpers(['images']);
        load_helpers(['frontend']);
        $this->cache = new UriCache(5, 'html');
        $this->cache->cacheLogin(true); //Van cho Caching cho du nguoi dung Login
        $this->cache->cacheMobile(true);
        $this->limit = option('default_limit') ?? 10;
        $this->data('site_name', option('site_title'));
        
        if(Session::get('user_id') != null || isset($_COOKIE['otakusic_amme'])){
            $this->usersModel->updateUser(Session::get('user_id') ?? $_COOKIE['otakusic_amme'], ['last_online' => date('Y-m-d H:i:s')]);
        }
    }
   
  
    public function detail($slug)
    {
        $this->track('detail');
        $cachedata = $this->cache->get();
        if (!empty($cachedata)) {
            $this->cache->headers();
            echo $cachedata;
            exit();
        } else {
            // ======================================== Details ========================================
            $manga = $this->mangaModel->getBySlug($slug, 'id, created_by, name, slug, thumb_url, latest_chapter, view_count, view_fake, slug_categories, status, created_role, origin_name, finish, categories, author, updated_at, release_year, content, translator');
            
            
            if(empty($manga) || $manga['status'] != 'active'){
                redirect(base_url());
            }
    
    
            // ======================================== chapters ========================================
            $fields = 'id, chapter_name, chapter_title, updated_at, chapter_slug, status';
            $where = 'manga_slug = ?';
            $params = [$slug];
            $chapters = $this->chapterModel->ListsFields($fields, $where, $params, 'CAST(chapter_name AS DECIMAL(10,2)) DESC', 1, 10000);
            
            // ======================================== comment ========================================
            $comment = $this->commentModel->ListsFields("*", 'status = ? AND manga_slug = ?', ['approved', $slug], 'created_at DESC', 1, 5);
    
            // Danh sách truyện đã lưu
            $saved = [];
            if(Session::has('user_id') || isset($_COOKIE['otakusic_amme'])){
                $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
                $saved = $this->contentModel->getPostByQuery('otakusic_user_content', " WHERE user_id = " . $user_id . " AND type = 'saved' AND manga_id = '" . $manga['id'] . "'");
            }
            
            
            $ratings = $this->ratingModel->ListsFields('*', 'manga_slug = ?', [$slug], "id DESC", 1, 1000);
            $countRating = count($ratings['data']) ;
            $sumRating = 0;
            foreach($ratings['data'] as $rating){
                $sumRating += $rating['rating'];
            }
            $avgRating = $countRating > 0 ? number_format($sumRating / $countRating, 1) : 0;
    
            // Gửi dữ liệu ra Views
            $this->data('manga', $manga);
            $this->data('comment', $comment);
            $this->data('chapters', $chapters);
            $this->data('saved_ids', $saved);
            $this->data('countRating', $countRating);
            $this->data('sumRating', $sumRating);
            $this->data('avgRating', $avgRating);
            $this->data('title', $manga['name'] . ' | Otakusic');
            $result = Render::html('Frontend/manga_detail', $this->data);
            $this->cache->set($result);
            echo $result;
            exit();
        }
    }

    public function chapter($slug = '', $chapter_number = '')
    {
        $this->track('chapter');
        $type = $_GET['type'] ?? '';
    
        // Lấy thông tin manga
        $manga = $this->mangaModel->getBySlug($slug, 'status, name, created_role, content, slug');
        $is_special_role = ($manga['created_role'] == 'translator' || $manga['created_role'] == 'creator');
        $is_logged_in = isset($_SESSION['user_id']) || isset($_COOKIE['otakusic_amme']);
    
        // Nếu không tìm thấy manga => về trang chủ
        if (empty($manga)) {
            redirect(base_url());
        }
        
        // Nếu không phải admin và manga chưa active => về trang chủ
        if ($type != 'admin' && $manga['status'] != 'active') {
            redirect(base_url());
        }
    
        // Lấy toàn bộ chapters để kiểm tra quyền xem
        $allChapters = $this->chapterModel->ListsFields('chapter_slug', 'manga_slug = ?', [$slug], 'id ASC', 1, 9999);
        $chapterSlugs = array_column($allChapters['data'], 'chapter_slug');
        $currentIndex = array_search($chapter_number, $chapterSlugs);
    
        // Danh sách truyện có chương khóa riêng
        $specialMangaRules = [
            'the-fragrant-flower-blooms-with-dignity-kaoru-hana-wa-rin-to-saku' => 140,
            'ban-cung-lop' => 1,
            'jujutsu-kaiden-modulo' => 1,
        ];
        
        // Nếu chưa đăng nhập và là role đặc biệt
        if (!$is_logged_in && $is_special_role) {
            $slugManga = $manga['slug'] ?? '';
        
            if (isset($specialMangaRules[$slugManga])) {
                // Lấy chương hiện tại
                $currentChapterInfo = $this->chapterModel->ListsFields(
                    'chapter_name',
                    'manga_slug = ? AND chapter_slug = ?',
                    [$slug, $chapter_number],
                    'id ASC',
                    1,
                    1
                );
        
                $chapterName = floatval($currentChapterInfo['data'][0]['chapter_name'] ?? 0);
        
                // Kiểm tra chương có vượt quá mức cho phép không
                if ($chapterName >= $specialMangaRules[$slugManga]) {
                    redirect(base_url());
                }
            } else {
                // Điều kiện chung (mặc định khóa sau 5 chương)
                if (count($allChapters['data']) > 5 && $currentIndex !== false && $currentIndex >= 5) {
                    redirect(base_url());
                }
            }
        }


    
        // Cache cho người dùng thông thường
        if ($type != 'admin') {
            $cachedata = $this->cache->get();
            if (!empty($cachedata)) {
                $this->cache->headers();
                echo $cachedata;
                exit();
            }
        }
    
        // ========================================
        // Lấy chi tiết chapter hiện tại
        $fields = 'id, chapter_name, chapter_title, api_url, chapter_slug, manga_slug, status';
        if ($type == 'admin') {
            $where = 'manga_slug = ? AND chapter_slug = ?';
            $params = [$slug, $chapter_number];
        } else {
            $where = 'manga_slug = ? AND chapter_slug = ? AND status = ?';
            $params = [$slug, $chapter_number, 'active'];
        }
    
        $currentChapter = $this->chapterModel->ListsFields($fields, $where, $params, 'id ASC', 1, 1);
    
        // Nếu không tìm thấy chapter hoặc chapter chưa active => về trang manga
        if (empty($currentChapter['data'][0])) {
            redirect(manga_detail($slug));
        }
    
        // ========================================
        // Lấy toàn bộ chapter cho danh sách
        if ($type == 'admin') {
            $whereAll = 'manga_slug = ?';
            $paramsAll = [$slug];
        } else {
            $whereAll = 'manga_slug = ? AND status = ?';
            $paramsAll = [$slug, 'active'];
        }
        $chapters = $this->chapterModel->ListsFields($fields, $whereAll, $paramsAll, 'id ASC', 1, 2000);
    
        // ========================================
        // Xử lý hiển thị chapter
        $link = $currentChapter['data'][0]['api_url'];
        $typeData = @is_array(json_decode($link)) ? 'self' : 'crawl';
    
        $this->data('error', false);
        $this->data('link', $link);
        $this->data('type', $typeData);
        $this->data('chapters', $chapters);
        $this->data('currentChapter', $currentChapter['data'][0]);
        $this->data('details', $manga);
        $this->data('chapter_number', $chapter_number);
        $this->data('title', $manga['name'] . ' | Chương ' . $currentChapter['data'][0]['chapter_name'] . " | Otakusic");
    
        $result = Render::html('Frontend/manga_chapter', $this->data);
        if ($type != 'admin') {
            $this->cache->set($result);
        }
        echo $result;
    }


    
    public function category($slug = '', $paged = 1)
    {
        $cachedata = $this->cache->get();
        if (!empty($cachedata)) {
            $this->cache->headers();
            echo $cachedata;
            exit();
        } else {
            $categories = $this->termModel->getTerms('slug, name');
            $curentCategory = $this->termModel->getTermBySlug($slug);
    
            usort($categories, function ($a, $b) {
                return strcmp($a['slug'], $b['slug']);  // So sánh chuỗi 'name'
            });
         
            $this->data('categories', $categories);
            $this->data('curentCategory', $curentCategory);
            $this->data('slug', $slug);
            $this->data('paged', $paged);
            $this->data('title', $curentCategory['name'] . ' | Thể loại | Otakusic');
            echo Render::html('Frontend/manga_category', $this->data);
        }
    }
    
    private function getUserIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        else return $_SERVER['REMOTE_ADDR'];
    
        return $visitorId;
    }

    private function getDeviceType() {
        $agent = $_SERVER['HTTP_USER_AGENT'];
        if (preg_match('/tablet|ipad/i', $agent)) return 'Tablet';
        elseif (preg_match('/mobile/i', $agent)) return 'Mobile';
        else return 'Desktop';
    }

    private function track($fields) {
        $user_id    = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        $user       = $this->usersModel->getUserById($user_id);
        $ip         = $this->getUserIP();
        $device     = $this->getDeviceType();
        $userAgent  = $_SERVER['HTTP_USER_AGENT'];
        
        // Chặn user-agent chứa "bot", "spider", "crawler" (không phân biệt hoa thường)
        // if (preg_match('/bot|spider|crawler/i', $userAgent)) {
        if (preg_match('/spider|crawler/i', $userAgent)) {
            redirect(base_url()); // Không ghi log, không xử lý gì cả
        }
        
        $where = "ip = ? AND device_type = ? AND user_agent = ?";
        $params = [$ip, $device, $userAgent];
        
        if($user != null){
            $where = "username = ?";
            $params = [$user['username']];
            
        }
        
        $checkExist = $this->visitorModel->ListsFields('id, count, detail, chapter',  $where, $params, '', 1, 1);
        
        if(empty($checkExist['data'])){
            $checkExist = $this->visitorModel->ListsFields('id, count, detail, chapter',  "ip = ? AND device_type = ? AND user_agent = ?", [$ip, $device, $userAgent], '', 1, 1);
        }
        
        if(empty($checkExist['data'])){
            $data = [
                'ip'                 => $ip,
                'device_type'        => $device,
                'user_agent'         => $userAgent,
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s'),
                'last_link'          => $_SERVER['REQUEST_URI'],
                $fields              => 1,
            ];
            if($user != null){
                $data['username']   = $user['username'];
                $data['fullname']    = $user['fullname'];
            }
            $this->visitorModel->addPost('otakusic_visitors', $data);
        } else {
            $data = [
                'device_type'        => $device,
                'updated_at'        => date('Y-m-d H:i:s'),
                $fields             => $checkExist['data'][0][$fields] + 1,
                'last_link'         => $_SERVER['REQUEST_URI']
            ];
            if($user != null){
                $data['username']   = $user['username'];
                $data['fullname']    = $user['fullname'];
            }
            $this->visitorModel->editPost('otakusic_visitors', $checkExist['data'][0]['id'], $data);
        }
        
    }
}
