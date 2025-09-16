<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;
use App\Models\TermsModel;
use App\Models\UsersModel;

class HistoryController extends BaseController
{
    protected $slug;
    protected $limit;
    protected $chapterModel;
    protected $mangaModel;
    protected $cardHistoryModel;
    protected $userModel;
    protected $name;
    protected $folder_view;
    protected $folder_uploads;
    protected $admin_user;

    public function __construct()
    {
        load_helpers(['backend']);
        $this->limit            = 50;
        $this->folder_uploads   = 'public/uploads/history/';
        $this->chapterModel     = new PostsModel('chapters');
        $this->mangaModel       = new PostsModel('manga');
        $this->userModel        = new UsersModel();
        $this->cardHistoryModel       = new PostsModel('card_history');
        
        $totalMangas = $this->mangaModel->countPosts('otakusic_manga');
        
        $chapterToday = $this->chapterModel->ListsFields('id',  'DATE(created_at) = CURDATE() ', [], '', 1, 10000);
        $updatedToday = count($chapterToday['data']);
        
        $chapterWeek = $this->chapterModel->ListsFields('id',  'YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) ', [], '', 1, 20000);
        $updatedWeek = count($chapterWeek['data']);
        
        $chapterMonth = $this->chapterModel->ListsFields('id',  'YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) ', [], '', 1, 30000);
        $updatedMonth = count($chapterMonth['data']);
        
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $this->admin_user = $this->userModel->getUserById($user_id);
        
        $this->data('updatedToday', $updatedToday);
        $this->data('updatedWeek', $updatedWeek);
        $this->data('updatedMonth', $updatedMonth);
        $this->data('totalMangas', $totalMangas);
        $this->data('admin_user', $this->admin_user);
    }

    public function index($paged = 1)
    {
        $this->slug = admin_url('history');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'id DESC';
        if(S_GET('q') != null){
            $where .= " AND (username LIKE ? OR fullname LIKE ? OR card_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('sort') != null){
            $order= S_GET('sort');
        }
       
        // Danh sách Manga
        $histories = $this->cardHistoryModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
       
        
        $this->data('histories', $histories);
        $this->data('paged', $paged);
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('title', 'Admin | Danh sách lịch sử người dùng nhận thẻ bài | Otakusic');
        
        $result = Render::html('Backend/history_index', $this->data);
        
        echo $result;
    }
    
    public function paged($paged)
    {
        $this->slug = admin_url('card');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'id DESC';
        if(S_GET('q') != null){
            $where .= " AND (username LIKE ? OR fullname LIKE ? OR card_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('sort') != null){
            $order= S_GET('sort');
        }
       
        // Danh sách Manga
        $histories = $this->cardHistoryModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
       
        
        $this->data('histories', $histories);
        $this->data('paged', $paged);
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('title', 'Admin | Danh sách lịch sử người dùng nhận thẻ bài | Otakusic');
        
        $result = Render::html('Backend/history_index', $this->data);
        
        echo $result;
    }
}
