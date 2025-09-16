<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;
use App\Models\UsersModel;

class GroupController extends BaseController
{
    protected $cache;
    protected $slug;
    protected $limit;
    protected $name;
    protected $groupModel;
    protected $userGroupModel;
    protected $bidModel;
    protected $chapterModel;
    protected $mangaModel;
    protected $folder_view;
    protected $folder_uploads;
    protected $slug_pagination;
    protected $admin_user;
    protected $user;

    public function __construct()
    {
        error_reporting(0);
        load_helpers(['backend']);
        $this->userModel        = new UsersModel();
        $this->groupModel       = new PostsModel('group');
        $this->userGroupModel   = new PostsModel('user_group');
        $this->chapterModel     = new PostsModel('chapters');
        $this->mangaModel       = new PostsModel('manga');
        $this->slug             = 'group';
        $this->slug_pagination  = 'group';
        $this->folder_view      = 'group';
        $this->folder_uploads   = 'public/uploads/group/';
        $this->name             = 'Vip';
        $this->limit            = 20;
        
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $this->user = $this->userModel->getUserById($user_id);
        
        if($this->user['role'] != 'admin' && $this->user['role'] != 'creator'){
            redirect(base_url('permission'));
        }
        
        $totalMangas = $this->mangaModel->countPosts('otakusic_manga');
        
        $chapterToday = $this->chapterModel->ListsFields('id',  'DATE(created_at) = CURDATE() ', [], '', 1, 1000);
        $updatedToday = count($chapterToday['data']);
        
        $chapterWeek = $this->chapterModel->ListsFields('id',  'YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) ', [], '', 1, 2000);
        $updatedWeek = count($chapterWeek['data']);
        
        $chapterMonth = $this->chapterModel->ListsFields('id',  'YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) ', [], '', 1, 3000);
        $updatedMonth = count($chapterMonth['data']);
        
        $this->data('updatedToday', $updatedToday);
        $this->data('updatedWeek', $updatedWeek);
        $this->data('updatedMonth', $updatedMonth);
        $this->data('totalMangas', $totalMangas);
    }

    public function index($paged = 1)
    {
        $this->slug = admin_url('group');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'id DESC';
        
        if(S_GET('q') != null){
            $where .= " AND ((name LIKE ? OR description LIKE ?))";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('status') != null){
            $where .= " AND status = ?";
            $params[] = S_GET('status');
        }
        
        if(S_GET('sort') != null){
            $order = S_GET('sort');
        }
        
        $groups = $this->groupModel->ListsFields("*", $where, $params, $order, 1, $limit);
        
        foreach ($groups['data'] as $key => $group){
            $userGroups = $this->userGroupModel->ListsFields("id", "group_id = ?", [$group['id']], "id DESC", 1, 100);
            $groups['data'][$key]['user'] = count($userGroups['data'] ?? array());
        }
        
      
        $this->data('groups', $groups);
        $this->data('paged', 1);
        $this->data('slug', $this->slug);
        $this->data('status', S_GET('status') ?? '');
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách bang hội | Otakusic');
        $result = Render::html('Backend/group_index', $this->data);
        echo $result;
    }

    public function paged($paged = 1)
    {
        $this->slug = admin_url('group');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'id DESC';
        
        if(S_GET('q') != null){
            $where .= " AND ((name LIKE ? OR description LIKE ?))";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('status') != null){
            $where .= " AND status = ?";
            $params[] = S_GET('status');
        }
        
        if(S_GET('sort') != null){
            $order = S_GET('sort');
        }
        
        $groups = $this->groupModel->ListsFields("*", $where, $params, $order, $paged, $limit);
        
        foreach ($groups['data'] as $key => $group){
            $userGroups = $this->userGroupModel->ListsFields("id", "group_id = ?", [$group['id']], "id DESC", 1, 100);
            $groups['data'][$key]['user'] = count($userGroups['data'] ?? array());
        }
      
        $this->data('groups', $groups);
        $this->data('paged', $paged);
        $this->data('slug', $this->slug);
        $this->data('status', S_GET('status') ?? '');
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách bang hội | Otakusic');
        $result = Render::html('Backend/group_index', $this->data);
        echo $result;
    }

    public function get($id)
    {
        header('Content-Type: application/json; charset=utf-8');
    
        // Lấy thông tin group
        $group = $this->groupModel->getById($id);
    
        // Lấy danh sách user group
        $userGroups = $this->userGroupModel->ListsFields("*", "group_id = ?", [$id], "role ASC", 1, 100);
        $group['users'] = $userGroups['data'];
    
        // Gán info tương ứng cho từng user
        foreach($group['users'] as $key => $userGroup){
            $userId = $userGroup['user_id'];
    
            $info = $this->groupModel->getAllPostsByQuery(
                "otakusic_user_group AS ug",
                "JOIN otakusic_user AS u ON u.id = ug.user_id
                 LEFT JOIN otakusic_level AS l ON l.experience_required = (
                    SELECT MAX(experience_required)
                    FROM otakusic_level
                    WHERE experience_required <= u.experience
                 )
                 WHERE ug.group_id = $id AND ug.user_id = $userId",
                "u.fullname, u.id, u.vip, ug.*, l.level"
            );
    
            $group['users'][$key]['info'] = $info;
        }
    
        echo json_encode([
            'group' => $group,
        ]);
    }


    public function status($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $status = $data[0];
        $current_status = $status == 'active' ? 'inactive' : 'active';
        
        $this->groupModel->editPost('otakusic_group', $id, [
                'status' => $current_status,
            ]);
            
        $response = [
            'success' => true,
            'status'  => $current_status,
        ];
       
        
        // Xuất JSON
        echo json_encode($response);
    }
}
