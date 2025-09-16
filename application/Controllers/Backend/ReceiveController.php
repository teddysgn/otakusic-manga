<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;
use App\Models\UsersModel;

class ReceiveController extends BaseController
{
    protected $slug;
    protected $limit;
    protected $name;
    protected $receiveModel;
    protected $chapterModel;
    protected $mangaModel;
    protected $userModel;
    protected $notificationModel;
    protected $folder_view;
    protected $folder_uploads;
    protected $slug_pagination;
    protected $admin_user;
    protected $user;

    public function __construct()
    {
        load_helpers(['backend']);
        $this->userModel        = new UsersModel();
        $this->receiveModel     = new PostsModel('receive');
        $this->chapterModel     = new PostsModel('chapters');
        $this->mangaModel       = new PostsModel('manga');
        $this->notificationModel        = new PostsModel('notifications');
        $this->slug             = 'vip';
        $this->slug_pagination  = 'vip';
        $this->folder_view      = 'vip';
        $this->folder_uploads   = 'public/uploads/receive/';
        $this->name             = 'Chuyển tiền';
        $this->limit            = 10;
        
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
        $this->slug = admin_url('receive');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'created_at DESC';
        if(S_GET('q') != null){
            $where .= " AND (fullname LIKE ? OR bank_user LIKE ? OR bank_number LIKE ? OR bank_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('sort') != null){
            $order= S_GET('sort');
        }
        
        if(S_GET('status') != null){
            $where .= " AND status = ?";
            $params[] = S_GET('status');
        }
        
        // Danh sách Manga
        $receives = $this->receiveModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
      
        $this->data('receives', $receives);
        $this->data('paged', 1);
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách yêu cầu chuyển tiền | Otakusic');
        $result = Render::html('Backend/receive_index', $this->data);
        echo $result;
    }

    public function paged($paged = 1)
    {
        $this->slug = admin_url('receive');
        $fields = '*';
        $limit = $this->limit;
        
        $where = '1 = 1';
        $params = array();
        $order = 'created_at DESC';
        if(S_GET('q') != null){
            $where .= " AND (fullname LIKE ? OR bank_user LIKE ? OR bank_number LIKE ? OR bank_name LIKE ?)";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        if(S_GET('sort') != null){
            $order= S_GET('sort');
        }
        
        if(S_GET('status') != null){
            $where .= " AND status = ?";
            $params[] = S_GET('status');
        }
        
        // Danh sách Manga
        $receives = $this->receiveModel->ListsFields($fields,  $where, $params, $order, $paged, $limit);
      
        $this->data('receives', $receives);
        $this->data('paged', $paged);
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách yêu cầu chuyển tiền | Otakusic');
        $result = Render::html('Backend/receive_index', $this->data);
        echo $result;
    }


    public function status($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $status = $data[0];
        $current_status = $status == 'approved' ? 'pending' : 'approved';
        
        $this->receiveModel->editPost('otakusic_receive', $id, [
            'status' => $current_status,
        ]);
        
        if($current_status == 'approved'){
            $item = $this->receiveModel->getById($id);
        
            $this->notificationModel->insert(['user_id' => $item['user_id'], 'message' => 'Otakusic đã xét duyệt yêu cầu nhận tiền của bạn. Số tiền bạn nhận được là ' . number_format($item['gold'] * 1000) . 'VNĐ', 'type' => 'notification', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s')]);
        }
        
        $response = [
            'success' => true,
            'status'  => $current_status,
        ];
       
        
        // Xuất JSON
        echo json_encode($response);
    }

    public function delete($id)
    {
        $item = $this->receiveModel->getById($id);

        if(empty($item)){
            $response = [
                'success' => false,
                'message' => 'Không thể xóa yêu cầu',
            ];
            echo json_encode($item['user_id']);
            exit;
        } else {
            $this->receiveModel->deletePost( 'otakusic_receive', $id);
            
            if($item['status'] == 'pending'){
                $user = $this->userModel->getUserById($item['user_id']);
                $this->userModel->updateUser($item['user_id'], ['gold' => $user['gold'] + $item['gold']]);
                $this->notificationModel->insert(['user_id' => $item['user_id'], 'message' => 'Yêu cầu gửi vàng của bạn không được duyệt. Số vàng sẽ được trả lại: ' . $item['gold'] . ' vàng', 'type' => 'notification', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s')]);
            }
            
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
