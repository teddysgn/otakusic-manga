<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;
use App\Models\TermsModel;
use App\Models\UsersModel;

class NotificationController extends BaseController
{
    protected $slug;
    protected $limit;
    protected $chapterModel;
    protected $mangaModel;
    protected $termModel;
    protected $userModel;
    protected $name;
    protected $folder_view;
    protected $folder_uploads;
    protected $admin_user;

    public function __construct()
    {
        load_helpers(['backend']);
        $this->limit            = 50;
        $this->folder_uploads   = 'public/uploads/manga/';
        $this->chapterModel     = new PostsModel('chapters');
        $this->mangaModel       = new PostsModel('manga');
        $this->userModel        = new UsersModel;
        $this->termModel        = new TermsModel();
        
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $this->admin_user = $this->userModel->getUserById($user_id);
        
        $totalMangas = $this->mangaModel->countPosts('otakusic_manga');
        
        $chapterToday = $this->chapterModel->ListsFields('id',  'DATE(created_at) = CURDATE() ', [], '', 1, 10000);
        $updatedToday = count($chapterToday['data']);
        
        $chapterWeek = $this->chapterModel->ListsFields('id',  'YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) ', [], '', 1, 20000);
        $updatedWeek = count($chapterWeek['data']);
        
        $chapterMonth = $this->chapterModel->ListsFields('id',  'YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) ', [], '', 1, 30000);
        $updatedMonth = count($chapterMonth['data']);
        
        $this->data('updatedToday', $updatedToday);
        $this->data('updatedWeek', $updatedWeek);
        $this->data('updatedMonth', $updatedMonth);
        $this->data('totalMangas', $totalMangas);
    }

    public function manga()
    {
        $this->slug = admin_url('notification/manga');
        $fields = '*';
        $limit = $this->limit;
        
        $where = 'type = ? AND (created_role = ? OR created_role = ?) AND DATE(updated_at) = ? ';
        $params = array('self' , 'translator', 'creator', date('Y-m-d'));
        $order = 'updated_at DESC';
        
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        if($user['role'] == 'author' || $user['role'] == 'translator' ){
            $where .= " AND (created_by = ?)";
            $params[] = $user['id'];
        }
        
        
        if(S_GET('q') != null){
            $where .= " AND (name LIKE ? OR slug LIKE ? OR origin_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        // Danh sách Manga
        $mangas = $this->mangaModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
        
        // Danh sách categories
        $categories = $this->termModel->getTerms('*');
        
        usort($categories, function ($a, $b) {
            return strcmp($a['slug'], $b['slug']);  // So sánh chuỗi 'name'
        });
        
        
        
        $this->data('categories', $categories);
        $this->data('user', $user);
        $this->data('mangas', $mangas);
        $this->data('paged', 1);
        $this->data('slug', $this->slug);
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách thông báo | Otakusic');
        
        echo Render::html('Backend/notification_manga', $this->data);
    }
    
    public function chapter()
    {
        $this->slug = admin_url('notification/chapter');
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        
        $fields = '*';
        $limit = $this->limit;
        $where = 'DATE(updated_at) = ? AND server_name IS NULL';
        $params = array(date('Y-m-d'));
        $order = 'CAST(chapter_name AS DECIMAL(10,2)) DESC';
        
        if(S_GET('q') != null){
            $where .= " AND ((chapter_title LIKE ? OR chapter_name LIKE ? OR manga_slug LIKE ?))";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .create_slug(S_GET('q')) . "%";
        }
        

        // Danh sách Manga
        $chapters = $this->chapterModel->ListsFields($fields,  $where, $params, $order, 1, $limit);

        $where = 'type = ? AND (created_role = ? OR created_role = ?) AND DATE(updated_at) = ? ';
        $params = array('self' , 'translator', 'creator', date('Y-m-d'));
        $order = 'updated_at DESC';
        
        if(S_GET('q') != null){
            $where .= " AND (name LIKE ? OR slug LIKE ? OR origin_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
       
        // Danh sách Manga
        $mangas = $this->mangaModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
      
        $this->data('chapters', $chapters);
        $this->data('mangas', $mangas);
        $this->data('user', $user);
        $this->data('paged', 1);
        $this->data('slug', $this->slug);
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách thông báo | Otakusic');
        
        echo Render::html('Backend/notification_chapter', $this->data);
    }
    
    public function paged($paged)
    {
        $this->slug = admin_url('manga');
        $fields = '*';
        $limit = $this->limit;
        $where = '1 = 1';
        $params = array();
        $order = 'updated_at DESC';
        if(S_GET('q') != null){
            $where .= " AND (name LIKE ? OR slug LIKE ? OR origin_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('featured') != null){
            $where .= " AND (featured = ?)";
            $params[] = S_GET('featured');
        }

        if(S_GET('type') != null){
            $where .= " AND type = ?";
            $params[] = S_GET('type');
        }
        
        if(S_GET('finish') != null){
            $where .= " AND finish = ?";
            $params[] = S_GET('finish');
        }
        
        if(S_GET('role') != null){
            $where .= " AND updated_role = ?";
            $params[] = S_GET('role');
        }
         
        if(S_GET('sort') != null){
            $order= S_GET('sort');
        }
        
        if($this->admin_user['role'] == 'author' || $this->admin_user['role'] == 'translator' ){
            $where .= " AND (updated_by = ?)";
            $params[] = Session::get('user_id');
        }
        
        if(S_GET('time') != null){
            switch (S_GET('time')) {
                case 'today':
                    $where .= " AND DATE(updated_at) = ?";
                    $params[] = date('Y-m-d');
                    break;
                case 'week':
                    $where .= " AND YEARWEEK(updated_at, 1) = ?";
                    $params[] = date('oW');
                    break;
                case 'month':
                    $where .= " AND YEAR(updated_at) = ? AND MONTH(updated_at) = ?";
                    $params[] = date('Y');
                    $params[] = date('n');
                    break;
            }
        }
        
        // Danh sách Movies
        $mangas = $this->mangaModel->ListsFields($fields,  $where, $params, $order, $paged, $limit);
        // Danh sách categories
        $categories = $this->termModel->getTerms('*');
        
        usort($categories, function ($a, $b) {
            return strcmp($a['slug'], $b['slug']);  // So sánh chuỗi 'name'
        });
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        $totalMangas = $this->mangaModel->countPosts('otakusic_manga');
        
        $this->data('mangas', $mangas);
        $this->data('user', $user);
        $this->data('totalMangas', $totalMangas);
        $this->data('categories', $categories);
        $this->data('paged', $paged);
        $this->data('slug', $this->slug);
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('featured', S_GET('featured') ?? '');
        $this->data('finish', S_GET('finish') ?? '');
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('type', S_GET('type') ?? '');
        $this->data('title', 'Admin | Danh sách truyện | Otakusic');
        $result = Render::html('Backend/manga_index', $this->data);
        echo $result;
    }

    public function get($slug)
    {
        header('Content-Type: application/json; charset=utf-8');
        $manga = $this->mangaModel->getBySlug($slug);

        $categories = $this->termModel->getTerms('*');
        
        usort($categories, function ($a, $b) {
            return strcmp($a['slug'], $b['slug']);  // So sánh chuỗi 'name'
        });

        echo json_encode([
                'manga' => $manga,
                'categories' => $categories
            ]);
    }
    
    public function status($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $status = $data[0];
        $current_status = $status == 'active' ? 'inactive' : 'active';
        $this->mangaModel->editPost('otakusic_manga', $id, ['status' => $current_status]);
        
        
        $manga = $this->mangaModel->getById($id);
        if($manga['updated_role'] == 'translator' && $current_status == 'active'){
            $user = $this->userModel->getById($manga['updated_by']);
            $this->userModel->editPost('otakusic_user', $manga['updated_by'], ['gold' => $user['gold'] + 20]);
        }
        
        $response = [
            'success' => true,
            'status'  => $current_status,
        ];
        
        // Xuất JSON
        echo json_encode($response);
    }
    
    public function featured($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $featured = $data[0];
        $current_featured = $featured == 'yes' ? 'no' : 'yes';
        $this->mangaModel->editPost('otakusic_manga', $id, ['featured' => $current_featured]);
        $response = [
            'success' => true,
            'featured'  => $current_featured,
        ];
       
        // Xuất JSON
        echo json_encode($response);
    }
    
    public function finish($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $finish = $data[0];
        $current_finish = $finish == 'completed' ? 'ongoing' : 'completed';
        $this->mangaModel->editPost('otakusic_manga', $id, ['finish' => $current_finish]);
        $response = [
            'success' => true,
            'finish'  => $current_finish,
        ];
       
        // Xuất JSON
        echo json_encode($response);
    }

    public function delete($id)
    {
        $item = $this->mangaModel->getById($id);

        if(empty($item)){
            
            $response = [
                'success' => false,
                'message' => 'Không thể xóa truyện',
            ];
            echo json_encode($response);
            exit;
        } else {
            $dir = $this->folder_uploads . $item['slug'];
            $mangas = $this->mangaModel->ListsFields('slug',  "slug = ?", [$item['slug']], '', 1, 2000);
            foreach($mangas['data'] as $manga){
                $this->chapterModel->deletePostCustom('otakusic_chapters', "manga_slug", $manga['slug']);
            }
            
            $this->mangaModel->deletePost('otakusic_manga', $id);
            deleteDirectory($dir);
        }
        
        $response = [
            'success' => true,
            'message'      => 'Xóa thành công',
            'id'        => $id
        ];
        
        // Xuất JSON
        echo json_encode($response);
    }
}
