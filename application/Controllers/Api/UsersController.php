<?php

namespace App\Controllers\Api;

use System\Core\BaseController;
use App\Models\UsersModel;
use System\Core\AppException;
use System\Libraries\Session;
use App\Models\PostsModel;

class UsersController extends BaseController
{
    protected $usersModel;
    protected $folder_uploads;
    protected $folder_uploads_trans;
    protected $vipModel;
    protected $transModel;
    protected $translatorModel;
    protected $receiveModel;
    protected $cmtInfoModel;
    protected $taskModel;
    protected $userTaskModel;
    protected $requestGroupModel;
    protected $frameModel;
    protected $userFrameModel;
    protected $auctionModel;
    protected $bidModel;
    protected $notificationModel;
    protected $levelModel;
    protected $userNoteModel;
    protected $userNoteLikeModel;
    protected $userReadChapterModel;


    public function __construct()
    {
        parent::__construct();
        load_helpers(['frontend']);
        $this->folder_uploads           = 'public/uploads/user/';
        $this->folder_uploads_trans     = 'public/uploads/trans/';
        $this->usersModel               = new UsersModel();
        $this->cmtInfoModel             = new PostsModel('comments');
        $this->receiveModel             = new PostsModel('receive');
        $this->vipModel                 = new PostsModel('vip_requests');
        $this->transModel               = new PostsModel('translate_requests');
        $this->translatorModel          = new PostsModel('translator');
        $this->taskModel                = new PostsModel('tasks');
        $this->levelModel               = new PostsModel('level');
        $this->userTaskModel            = new PostsModel('user_tasks');
        $this->userNoteModel            = new PostsModel('user_note');
        $this->userNoteLikeModel        = new PostsModel('user_note_likes');
        $this->userReadChapterModel     = new PostsModel('user_read_chapter');
        $this->requestGroupModel        = new PostsModel('group_requests');
        $this->frameModel               = new PostsModel('frames');
        $this->userFrameModel           = new PostsModel('user_frames');
        $this->auctionModel             = new PostsModel('auctions');
        $this->bidModel                 = new PostsModel('bids');
        $this->notificationModel        = new PostsModel('notifications');
        $this->eventModel               = new PostsModel('event_login');
        
        
    }

    // Lấy danh sách tất cả người dùng
    public function index() {
        try {
            $users = $this->usersModel->getUsers();
            $this->success($users, 'Users retrieved successfully.');
        } catch (AppException $e) {
            $this->error($e->getMessage(), [], 500);
        }
    }
    
    public function getId() {
        header('Content-Type: application/json');
        $user_id = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        $user = $this->usersModel->getUserByIdField('avatar, fullname, username, vip, gold, silver, frame, id, role, last_online', $user_id);
        
        echo json_encode([
            'id' => $user_id,
            'user' => $user
        ]);
    }
    
    // Check người dùng trong manga_detail để cho phép comment
    public function get(){
        header('Content-Type: application/json');
        $isLoggedIn = Session::get('user_id') ?? isset($_COOKIE['otakusic_amme']);
        if ($isLoggedIn != null) {
            $html = '<div class="bg-white/15 rounded-lg py-4 mb-6">
                        <textarea id="comment-text" placeholder="Để lại bình luận..." class="w-full bg-dark/15 text-dark p-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary resize-none" rows="3"></textarea>
                        <div class="flex justify-end mt-3">
                          <button id="submit-comment" class="bg-primary hover:bg-secondary text-white px-4 py-2 rounded-lg transition">Bình luận</button>
                        </div>
                      </div>';
            echo json_encode([
                'status' => 'success',
                'logged_in' => true,
                'html' => $html
            ]);
        } else {
            $html = ' <div class="bg-pink-900/20 rounded-lg p-4 mb-6 text-center text-dark/70">
                      Bạn cần <span data-toggle="auth-popup" class="text-primary underline hover:text-secondary">đăng nhập</span> để bình luận.
                    </div>';
            echo json_encode([
                'status' => 'unauthorized',
                'logged_in' => false,
                'html' => $html
            ]);
        }
    }
    
    // Lấy danh sách tất cả người dùng
    public function info() {
        header('Content-Type: application/json');
        $isLoggedIn = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $usersModel = new UsersModel();
        $user = $usersModel->getUserByIdField('avatar, fullname, username, vip, gold, silver, frame, id, role', $isLoggedIn);

        if ($user == null || !isset($_COOKIE['otakusic_amme'])) {
            // Giao diện khi chưa đăng nhập
            $html = '<a href="' . base_url('login') . '" class="text-dark hover:text-primary flex items-center gap-2 border border-4 border-primary px-2 py-1 rounded-lg">
                        <i class="fa-regular fa-user"></i>
                        <span class="hidden md:inline">Tài khoản</span>
                    </a>';
            echo json_encode(['html' => $html]);
            exit;
        } else {
            $avatar = !empty($user['avatar']) ? htmlspecialchars($user['avatar']) : 'default.jpg';
            $fullname = htmlspecialchars($user['fullname']) ?? 'user';
            $username = htmlspecialchars($user['username']);
            $vip = htmlspecialchars($user['vip']);
            $gold = number_format($user['gold']);
            $silver = number_format($user['silver']);
            
            $frame = '/public/uploads/frame/' . $user['frame'];
            $framePath = $_SERVER['DOCUMENT_ROOT'] . $frame;
            
            if (!file_exists($framePath) || $user['frame'] == null) {
                $frame = '/public/uploads/frame/default.png';
            }
            
            $shape = $this->frameModel->getByField('picture', $user['frame'])['shape'] ?? 'circle';
         
            $frameHtml = '<img src="'.$frame.'" alt="Khung avatar" class="absolute inset-0 w-full h-full object-contain pointer-events-none z-30" />';
            
            if($shape == 'square'){
                $userAvatar = '<img id="user-avatar" src="/public/uploads/user/'.$avatar.'" alt="'.$fullname.'" class="absolute top-1/2 left-1/2 w-8 h-8 -translate-x-1/2 -translate-y-1/2 object-cover z-20" />';
            }
            
            if($shape == 'circle'){
                $userAvatar = '<img id="user-avatar" src="/public/uploads/user/'.$avatar.'" alt="'.$fullname.'" class="absolute top-1/2 left-1/2 w-9 h-9 rounded-full -translate-x-1/2 -translate-y-1/2 object-cover z-20" />';
            }
            
           
            $accountLabel       = 'Tài khoản';
            $adminLabel         = 'Truy cập Adminn';
            $historyLabel       = 'Lịch sử';
            $savedLabel         = 'Đã lưu';
            $logoutLabel        = 'Đăng xuất';
            $notificationLabel  = 'Thông báo';
            
            if($user['role'] == 'designer'){
                $accountLabel       = 'Account';
                $adminLabel         = 'Access Admin';
                $historyLabel       = 'History';
                $savedLabel         = 'Saved';
                $logoutLabel        = 'Logout';
                $notificationLabel  = 'Notifications';
            }
            
            $admin = $user['role'] != 'user' ? true : false;
            
            $adminHtml = '';
            if($user['role'] != 'user'){
                $adminHtml = '<a href="'.admin_url('manga').'" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fa-solid fa-user-tie w-6 text-center text-dark"></i>
                                    <span class="ml-2 text-dark">'.$adminLabel.'</span>
                                </a>';
            }
                                        
            $html = '<div class="relative group inline-block">
                        <button id="user-menu-toggle" class="peer flex items-center gap-2 text-white hover:text-primary focus:outline-none">
                            <div class="relative w-12 h-12">
                                '.$frameHtml.$userAvatar.'
                            </div>
                            <span class="font-medium text-dark hidden md:inline text-primary">'.$fullname.'</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-primary group-hover:rotate-180 transition-transform duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="user-dropdown" class="absolute right-0 mt-2 w-64 bg-white border border-primary rounded-md shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 delay-150 z-50">
                            <!-- Header -->
                            <div class="p-4 flex items-center border-b border-primary gap-2">
                                <div class="relative w-12 h-12">
                                    <a href="'.base_url('user/profile').'">
                                        '.$frameHtml.$userAvatar.'
                                        
                                    </a>
                                </div>
                                
                                <div>
                                    <a href="'.base_url('user/profile').'">
                                        <p class="text-dark text-base font-semibold">'.$fullname.'</p>
                                        <p class="text-dark text-sm flex">
                                            <span>'.$username.'</span>
                                        </p>
                                    </a>
                                </div>
                            </div>
                            
                            
                            
                            <div class="py-2 px-4 grid grid-cols-2 gap-6">
                                <div class="flex gap-2">
                                    <svg width="64" height="64" class="w-5 h-5" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                      <circle cx="32" cy="32" r="30" fill="#FFD700" stroke="#CFA300" stroke-width="4"/>
                                      <text x="32" y="38" font-size="24" text-anchor="middle" fill="#CFA300" font-weight="bold">$</text>
                                    </svg>
                                    <span class="text-sm text-dark">'.$gold.'</span>
                                </div>
                                
                                <div class="flex gap-2">
                                    <svg width="64" height="64" class="w-5 h-5" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                      <circle cx="32" cy="32" r="30" fill="#C0C0C0" stroke="#A9A9A9" stroke-width="4"/>
                                      <text x="32" y="38" font-size="24" text-anchor="middle" fill="#6E6E6E" font-weight="bold">S</text>
                                    </svg>

                                    <span class="text-sm text-dark">'.$silver.'</span>
                                </div>
                            </div>

                            
                            <nav class="py-2">
                                <a href="'.base_url('user/profile').'" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fa-regular fa-user w-6 text-center text-dark"></i>
                                    <span class="ml-2 text-dark">'.$accountLabel.'</span>
                                    <div class="flex items-center">
                                        <span class="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white text-xs px-2 py-1 rounded-full font-semibold flex items-center">
                                            <i class="fas fa-crown mr-1 text-dark"></i> VIP '.$vip.'                          
                                        </span>
                                    </div>
                                </a>
                                '.$adminHtml.'
                                <a href="'.base_url('user/profile').'?type=history" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fas fa-history w-6 text-center text-dark"></i>
                                    <span class="ml-2 text-dark">'.$historyLabel.'</span>
                                </a>
                                <a href="'.base_url('user/profile').'?type=saved" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fas fa-bookmark w-6 text-center text-dark"></i>
                                    <span class="ml-2 text-dark">'.$savedLabel.'</span>
                                </a>
                                <a href="'.base_url('user/profile').'?type=notification" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fas fa-solid fa-bell w-6 text-center text-dark"></i>
                                    <span class="ml-2 text-dark">'.$notificationLabel.'</span>
                                </a>
                            
                                <a href="'.base_url('logout').'" class="group flex items-center gap-1 px-4 py-2 text-gray-300 hover:bg-gray-200 transition-colors">
                                    <i class="fa-solid fa-right-from-bracket w-6 text-center rotate-180 text-dark"></i>
                                    <span class="ml-2 text-dark">'.$logoutLabel.'</span>
                                </a>
                            </nav>
                        </div>
                    </div>              
                    ';
                echo json_encode(['html' => $html]);
                exit;
        }
    }

    // Lấy thông tin người dùng theo ID
    public function show($id = '') {
        try {
            $user = $this->usersModel->getUserByIdF($id);
            if ($user) {
                $this->success($user, 'User retrieved successfully.');
            } else {
                $this->error('User not found', [], 404);
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), [], 500);
        }
    }

    // Thêm người dùng mới
    public function store() {
        try {
            $data = [
                'name' => $_POST['name'] ?? null,
                'email' => $_POST['email'] ?? null,
                'password' => $_POST['password'] ?? null,
                'age' => $_POST['age'] ?? null,
            ];

            $userId = $this->usersModel->addUser($data);
            if ($userId) {
                $this->success(['user_id' => $userId], 'User created successfully.');
            } else {
                $this->error('Failed to create user');
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), [], 500);
        }
    }

    // Cập nhật thông tin người dùng
    public function update() {
        $id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        
            // Lấy thông tin user hiện tại
            $user = $this->usersModel->getUserById($id);
            if (!$user) {
                return $this->error('Không tìm thấy người dùng.');
            }

            $data = [];

            // ===== 1. Đổi mật khẩu =====
            if (
                isset($_POST['current-password'], $_POST['new-password'], $_POST['confirm-password']) &&
                $_POST['current-password'] !== '' &&
                $_POST['new-password'] !== '' &&
                $_POST['confirm-password'] !== ''
            ) {
                $current = trim($_POST['current-password']);
                $new     = trim($_POST['new-password']);
                $confirm = trim($_POST['confirm-password']);
                
                if (mb_strlen($new) < 8) {
                    return $this->error('Password yêu cầu có 8 ký tự');
                }

                if ($new !== $confirm) {
                    return $this->error('Mật khẩu xác nhận không khớp.');
                }

                if (md5($current) !== $user['password']) {
                    return $this->error('Mật khẩu hiện tại không chính xác.');
                }

                $data['password'] = md5($new);
            }

            // ===== 2. Validate và cập nhật thông tin cá nhân =====
            $fullname   = trim((string) S_POST('fullname'));
            $gender     = trim((string) S_POST('gender')) ?? $user['gender'];
            $phone      =  trim((string) S_POST('phone'));
            $birthdate = trim((string) S_POST('birthdate'));


            if ($fullname !== '') {
                if (mb_strlen($fullname) < 2) {
                    return $this->error('Họ tên quá ngắn.');
                }
                $data['fullname'] = $fullname;
            }
            
            if ($gender !== '') {
                $data['gender'] = $gender;
            }

            if ($phone !== '') {
                if (!preg_match('/^0[0-9]{9}$/', $phone)) {
                    return $this->error('Số điện thoại không hợp lệ. Phải bắt đầu bằng 0 và có 10 số.');
                }
                $data['phone'] = $phone;
            }

            if ($birthdate !== '') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
                    return $this->error('Ngày sinh không hợp lệ.');
                }
            
                $today = date('Y-m-d');
                if ($birthdate > $today) {
                    return $this->error('Ngày sinh không được lớn hơn hôm nay.');
                }
            
                // Kiểm tra tuổi phải lớn hơn hoặc bằng 14
                $age = date_diff(date_create($birthdate), date_create($today))->y;
                if ($age < 14) {
                    return $this->error('Tuổi phải lớn hơn hoặc bằng 14.');
                }
            
                $data['birthdate'] = $birthdate;
            }

            // ===== 3. Cập nhật avatar =====
            if (isset($_FILES['avatar']) && $_FILES['avatar']["error"] == 0 && $_FILES['avatar']["name"] != '') {
                $src = $_FILES['avatar']['tmp_name'];
                $originalName = $_FILES['avatar']['name'];
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                // Tạo thư mục nếu chưa có
                if (!file_exists($this->folder_uploads)) {
                    mkdir($this->folder_uploads, 0777, true);
                }

                // Tạo tên file mới
                do {
                    $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.' . $ext;
                    $destination = $this->folder_uploads . $newName;
                } while (file_exists($destination));

                if (!move_uploaded_file($src, $destination)) {
                    return $this->error('Không thể lưu ảnh upload.');
                }

                $data['avatar'] = $newName;

                // Xoá ảnh cũ nếu có
                $hidden_picture = S_POST('hidden_picture');
                if (!empty($hidden_picture) && $hidden_picture != 'default.jpg') {
                    $oldPath = $this->folder_uploads . $hidden_picture;
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
            }

            // ===== 4. Cập nhật frame (nếu có) =====
            if (!empty($_POST['frame']) && is_numeric($_POST['frame'])) {
                $newFrame = (int) $_POST['frame'];

                if ($newFrame > (int) $user['vip']) {
                    return $this->error("Bạn chưa đủ VIP để chọn khung này.");
                }

                $data['frame'] = $newFrame;
                $data['shape'] = $this->frameModel->getByField('picture', $newFrame)['shape'] ?? 'circle';
            }

            // ===== 5. Không có gì thay đổi =====
            if (empty($data)) {
                return $this->error('Không có thay đổi nào được gửi.');
            }
            
            $data['updated_at'] = date('Y-m-d H:i:s');
            

            // ===== 6. Thực hiện cập nhật =====
            
            $result = $this->usersModel->updateUser($id, $data);
            $result_usr = $this->cmtInfoModel->editPostIdPre('otakusic_comments' ,$id, $data);

            if ($result) {
                $updatedUser = $this->usersModel->getUserById($id);
                
                $this->taskModel                = new PostsModel('tasks');
                $this->userTaskModel            = new PostsModel('user_tasks');
                
                $tasks = $this->taskModel->ListsFields("*", 'action_type = ?', ['update'], 'id DESC', 1, 20);
                
                foreach ($tasks['data'] as $task) {
                    $taskId         = $task['id'];
                    $goal           = (int)$task['goal'];
                    $actionType     = $task['action_type'];
                    $xpReward       = (int)$task['xp_reward'];
                    $silverReward   = (int)$task['silver_reward'];
                    $type           = $task['type'];
                    $created        = $task['created_at'];
                
                    $userTask   = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$updatedUser['id'], $taskId], 'id DESC', 1, 1)['data'][0] ?? null;
               
                    if (!$userTask) {
                        $this->userTaskModel->insert([
                            'user_id'       => $updatedUser['id'],
                            'task_id'       => $taskId,
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'completed_at'  => date('Y-m-d H:i:s'),
                            'type'          => $type
                        ]);
                        
                        $this->usersModel->updateUser($user['id'], ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                    } else {
                        if ((int)$userTask['completed']) {
                            continue; // đã hoàn thành → bỏ qua
                        }
                    }
                }
                
                Session::set('user', $updatedUser);

                return $this->success([], 'Cập nhật thành công.');
            } else {
                return $this->error('Không thể cập nhật dữ liệu.');
            }
    }
    
    // Thay đổi frame
    public function frame(){
        $id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
    
        if (!$id) {
            return $this->error('Bạn chưa đăng nhập.');
        }
    
        try {
            $user = $this->usersModel->getUserById($id);
            if (!$user) {
                return $this->error('Không tìm thấy người dùng.');
            }
    
            $frameKey = isset($_POST['frame']) ? trim($_POST['frame']) : '';
            if ($frameKey === '') {
                return $this->error('Khung không hợp lệ.');
            }
            
            if (empty($frameKey)) {
                return $this->error('Khung không hợp lệ.');
            }
    
            // Lấy thông tin khung
            $frame = $this->frameModel->getByField('frame_key', $frameKey);
    
            if (!$frame) {
                return $this->error('Khung không tồn tại hoặc đã bị vô hiệu hóa.');
            }
    
            $isOwned = false;
    
            switch ($frame['type']) {
                case 'free':
                    $isOwned = true;
                    break;
    
                case 'vip':
                    $requiredVip = (int) ($frame['required_vip'] ?? 0);
                    $isOwned = ((int) $user['vip']) >= $requiredVip;
                    break;
                    
                case 'level':
                    $requiredLevel = (int) ($frame['required_lelvel'] ?? 0);
                    $isOwned = ((int) $user['level']) >= $requiredLevel;
                    break;
    
                case 'purchased':
                    $owned = $this->checkUserOwnsFrame($id, $frameKey); // Tự viết hàm này hoặc thay thế bằng raw query
                    $isOwned = $owned;
                    break;
                case 'season':
                    $owned = $this->checkUserOwnsFrame($id, $frameKey); // Tự viết hàm này hoặc thay thế bằng raw query
                    $isOwned = $owned;
                    break;
                case 'event':
                    $owned = $this->checkUserOwnsFrame($id, $frameKey); // Tự viết hàm này hoặc thay thế bằng raw query
                    $isOwned = $owned;
                    break;
            }
            
            if($user['role'] != 'admin' || $user['role'] != 'creator'){
                if (!$isOwned) {
                    return $this->error('Bạn chưa sở hữu khung này.');
                }
            }
    
            // Cập nhật frame cho user
            $update = $this->usersModel->updateUser($id, ['frame' => $frame['picture']]);
            $this->cmtInfoModel->editPostIdPre('otakusic_comments', $id, ['frame' => $frame['picture'], 'shape' => $frame['shape']]);
    
            if ($update) {
                // Lưu lại session
                $updatedUser = $this->usersModel->getUserById($id);
                Session::set('user', $updatedUser);
    
                return $this->success([], 'Đã thay đổi khung.');
            } else {
                return $this->error('Không thể cập nhật khung.');
            }
    
        } catch (AppException $e) {
            return $this->error($e->getMessage(), [], 500);
        }
    }
    
    // Mua frame mới
    public function buy() {
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme']; // Lấy ID người dùng từ phiên đăng nhập
        $frameKey = $_POST['frame'] ?? '';
        
        if (empty($frameKey)) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin frame']);
            exit;
        }
        
        // Lấy thông tin khung
        $frame = $this->frameModel->getByField('frame_key', $frameKey);
        
        if (!$frame || !in_array($frame['type'], ['purchased', 'season', 'event'])) {
            echo json_encode(['status' => 'error', 'message' => 'Frame không tồn tại hoặc không thể mua']);
            exit;
        }
    
        $user = $this->usersModel->getUserById($userId);
        $price = (int) $frame['price'];
    
        if ($user['silver'] < $price) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn không đủ xu bạc để mua khung này']);
            exit;
        }
    
        // Kiểm tra đã sở hữu chưa
        $userHasFrame = $this->userFrameModel->ListsFields('*', 'frame_key = ? AND user_id = ?', [$frameKey, $userId], 'id ASC', 1, 100);
        if (!empty($userHasFrame['data'])) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn đã sở hữu khung này']);
            exit;
        }
    
        // Trừ xu bạc
        $this->usersModel->updateUser($userId, ['silver' => $user['silver'] - $price, 'frame' => $frameKey]);
    
        // Thêm frame cho user
        $this->userFrameModel->insert([
            'user_id' => $userId,
            'frame_key' => $frameKey,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    
        echo json_encode(['status' => 'success', 'message' => 'Mua khung thành công']);
    }
    
    // Lấy danh sách đấu giá
    public function auction() {
        header('Content-Type: application/json');

        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $user = $this->usersModel->getUserById($user_id);        
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn chưa đăng nhập']);
            exit;
        }
        
        $frame_id = $_POST['frame_id'] ?? null;
        $starting_price = $_POST['starting_price'] ?? null;
        
        // Validate
        if (!$starting_price) {
            echo json_encode(['status' => 'error', 'message' => 'Vui lòng nhập giá khởi !!!']);
            exit;
        }
        
        if ($starting_price < 1000) {
            echo json_encode(['status' => 'error', 'message' => 'Giá khỏi  phải lớn hơn 1000']);
            exit;
        }
        
        if (!$frame_id) {
            echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn khung hình!!!']);
            exit;
        }
        
        $checkOwner = $this->userFrameModel->ListsFields("*", "user_id = ? AND frame_key = ?", [$user_id, $frame_id], "", 1 , 1);
        $frame = $this->frameModel->getByField('frame_key', $frame_id);
        if (count($checkOwner['data']) === 0 && ($user['role'] !== 'admin' || $user['role'] !== 'creator')) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn không sở hữu frame này']);
            exit;
        }
        
        $dataAutions = [
            'highest_bid'           => $starting_price,
            'highest_bid_user_id'   => $user_id,
            'owner'                 => $user_id,
            'frame_id'              => $frame['id'],
            'starting_price'        => $starting_price,
            'start_time'            => date('Y-m-d H:i:s', time()),
            'end_time'              => date('Y-m-d H:i:s', time() + 7 * 24 * 60 * 60),
            'status'                => 'active' 
        ];
        $idAuction = $this->auctionModel->insert($dataAutions);
        
        $dataBids = [
            'auction_id'    => $idAuction,
            'user_id'       => $user_id,
            'bid_amount'    => $starting_price,
            'bid_time'      => date('Y-m-d H:i:s', time()),
        ];
        $this->bidModel->insert($dataBids);
        
        echo json_encode(['status' => 'success', 'message' => "Tạo phiên đấu giá thành công!!!"]);
    }

    // Xóa người dùng
    public function delete($id) {
        try {
            $result = $this->usersModel->deleteUser($id);
            if ($result) {
                $this->success([], 'User deleted successfully.');
            } else {
                $this->error('Failed to delete user');
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), [], 500);
        }
    }

    // File: VipRequestController.php
    public function viprequest() {

        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $vipLevel = (int) S_POST('vip_level');
        $user = $this->usersModel->getUserById($user_id);        

        $data = [
            'user_id'       => $user_id,
            'user_name'     => $user['username'],
            'fullname'      => $user['fullname'],
            'phone'         => $user['phone'],
            'current_vip'   => $user['vip'],
            'vip_level'     => $vipLevel,
            'status'        => 'pending',
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        $result = $this->vipModel->insert($data);

        if (!$result) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create VIP request']);
            exit;
        }

        echo json_encode(['status' => 'success']);
        exit;
    }

    // Handle yêu cầu dịch truyện
    public function transrequest() {
        $user_id    = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $user       = $this->usersModel->getUserById($user_id);        
        $title      = S_POST('title');
        $link       = S_POST('link');
        $note       = S_POST('note') ?? '';
        $createdAt  = date('Y-m-d H:i:s');

        // Xử lý ảnh bìa upload
        $picture = null;

        if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0 && $_FILES['picture']['name'] !== '') {
            $src = $_FILES['picture']['tmp_name'];
            $originalName = $_FILES['picture']['name'];
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            // Tạo thư mục nếu chưa có
            if (!file_exists($this->folder_uploads_trans)) {
                mkdir($this->folder_uploads_trans, 0777, true);
            }

            // Tạo tên file mới
            do {
                $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.' . $ext;
                $destination = $this->folder_uploads_trans . $newName;
            } while (file_exists($destination));

            // Di chuyển file
            if (!move_uploaded_file($src, $destination)) {
                echo json_encode(['status' => 'error', 'message' => 'Không thể lưu ảnh bìa.']);
                exit;
            }

            $picture = $newName;

            // Optional: Xoá ảnh cũ nếu có (nếu bạn truyền hidden_picture từ form)
            $oldPicture = S_POST('hidden_picture');
            if (!empty($oldPicture)) {
                $oldPath = $this->folder_uploads_trans . $oldPicture;
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
        }

        $data = [
            'user_id'       => $user_id,
            'user_name'     => $user['username'],
            'fullname'      => $user['fullname'],
            'phone'         => $user['phone'],
            'title'         => $title,
            'picture'       => $picture,
            'link'          => $link,
            'note'          => $note,
            'status'        => 'pending',
            'is_seen'       => 0,
            'created_at'    => $createdAt
        ];

        $result = $this->transModel->insert($data);

        if (!$result) {
            echo json_encode(['status' => 'error', 'message' => 'Yêu cầu dịch không thành công']);
            exit;
        }

        echo json_encode(['status' => 'success']);
        exit;
    }
    
    // Handle yêu cầu trở thành dịch giả
    public function translator() {
        $user_id        = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $user           = $this->usersModel->getUserById($user_id);       
        $fullname       = S_POST('fullname');
        $phone          = S_POST('phone');
        $link           = S_POST('link');
        $social_media   = S_POST('social_media') ?? '';
        $category       = S_POST('category');
        $quantity       = S_POST('quantity');
        $note           = S_POST('note');
        $createdAt      = date('Y-m-d H:i:s');

        $data = [
            'user_id'       => $user_id,
            'username'      => $user['username'],
            'fullname'      => $fullname,
            'link'          => $link,
            'social_media'  => $social_media,
            'category'      => $category,
            'quantity'      => $quantity,
            'note'          => $note,
            'phone'         => $phone,
            'status'        => 'pending',
            'is_seen'       => 0,
            'created_at'    => $createdAt
        ];

        $result = $this->translatorModel->insert($data);
        
        if (!$result) {
            echo json_encode(['status' => 'error', 'message' => 'Yêu cầu dịch không thành công']);
            exit;
        }
        
        if($fullname != $user['fullname'] || $phone != $user['phone']){
            $dataUser = [
                'phone'     => $phone,
                'fullname'  => $fullname
            ];
            
            $this->usersModel->updateUser($user_id, $dataUser);
        }
        
        echo json_encode(['status' => 'success']);
        exit;
    }
    
    // Đổi bạc -> vàng
    public function exchange() {
        header('Content-Type: application/json');
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $silver = intval($_POST['silver'] ?? 500);
        $rate = 500;
    
        if ($silver <= 0 || $silver % $rate !== 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Số xu không hợp lệ. Phải chia hết cho 500.'
            ]);
            exit;
        } else {
            $user = $this->usersModel->getUserById($userId);
            if (!$user) {
                echo json_encode([
                    'status' => 'error',
                    'message' => "Bang chưa đăng nhập!!!",
                ]);
                exit;
            } else {
                $gold = intdiv($silver, $rate);
                $data = [
                    'silver'        => $user['silver'] - $silver,
                    'gold'          => $user['gold'] + (int)$gold,
                ];
                
                $this->usersModel->updateUser($userId, $data);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => "Bạn đã đổi thành công {$gold} xu vàng!",
                    'data'  => $data
                ]);
                exit;
            }
        }
    }
    
    // Handle yêu cầu rút tiền (HPay)
    public function receive() {
        header('Content-Type: application/json');
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $gold = intval(S_POST('gold') ?? 0);
    
        if ($gold <= 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Số xu không hợp lệ.'
            ]);
            exit;
        } else {
            $user = $this->usersModel->getUserById($userId);
            
            if($gold < $user['gold']){
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Xu bạn nhập vào không được lớn hơn xu bạn đang có!'
                ]);
                exit;
            }
            
            if (!$user) {
                echo json_encode([
                    'status' => 'error',
                    'message' => "Có lỗi xảy ra!!!",
                ]);
                exit;
            } else {
                // Xử lý phía Hpay
                // $requestId          = "req_" . uniqid();
                // $merchantId         = "67756";
                // $merchantEmail      = "demo@hpay.com.vn";
                // $bankName           = S_POST('bank_name');
                // $bankAccountNumber  = S_POST('bank_number');
                // $bankAccountName    = S_POST('bank_user');
                // $amount             = $gold * 1000;
                // $note               = S_POST('note');
                // $secure_pass        = "5f5e3fe76fef8487e3a128ce910d4144";
                
                // // Build string to sign
                // $signString     = "{$requestId}|{$merchantId}|{$amount}|{$bankAccountNumber}|{$secure_pass}";
        
                // // Load private key
                // $privateKeyPem  = file_get_contents('/home/u134300833/domains/otakusic.com/public_html/merchantIbftKey.pem');
                // $privateKey     = openssl_pkey_get_private($privateKeyPem);
                // if (!$privateKey) {
                //     die("Failed to load private key. Check PEM format.\n");
                // }
                
                // // Sign
                // $signature = '';
                // $ok = openssl_sign($signString, $signature, $privateKey, OPENSSL_ALGO_SHA256);
                // if (!$ok) {
                //     die("Failed to sign data.\n");
                // }
                // $secureChain = base64_encode($signature);
        
                // // Build JSON request
                // $jsonData = json_encode([
                //     "requestId"         => $requestId,
                //     "merchantId"        => $merchantId,
                //     "merchantEmail"     => $merchantEmail,
                //     "bankName"          => $bankName,
                //     "bankAccountNumber" => $bankAccountNumber,
                //     "bankAccountName"   => $bankAccountName,
                //     "amount"            => $amount,
                //     "note"              => $note,
                //     "secureChain"       => $secureChain
                // ], JSON_UNESCAPED_SLASHES);
                
                
                // // Send CURL
                // $ch = curl_init("https://account-sandbox.hpay.com.vn/api/ibft/create");
                // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                // curl_setopt($ch, CURLOPT_POST, true);
                // curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
                // curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
                // $response = curl_exec($ch);
                // if ($response === false) {
                //     die("Curl failed: " . curl_error($ch));
                // }
                
               
                // $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                // curl_close($ch);
                
                // $message = 'Giao dịch thất bại!!!';  // mặc định

                // $result = json_decode($response, true);
                // if (is_array($result)) {
                //     if (isset($result['data']['message'])) {
                //         $message = $result['data']['message'];
                //     } elseif (isset($result['status'])) {
                //         $message = $result['status'];
                //     }
                // }
                
                
                // // Kiểm tra error_code
                // if (!isset($result['error_code']) || $result['error_code'] != "000") {
                //     echo json_encode([
                //         'status'  => 'error',
                //         'code'    => $http_status,
                //         'message' => $message,
                //     ]);
                //     exit;
                // }
                
                
                
                // Xử lý phía Otakusic
                
                $data = [
                    'request_id'    => "req_" . uniqid(),
                    'username'      => $user['username'],
                    'fullname'      => $user['fullname'],
                    'user_id'       => $user['id'],
                    'role'          => $user['role'],
                    'gold'          => $gold,
                    'bank_number'   => S_POST('bank_number'),
                    'bank_name'     => S_POST('bank_name') . ' - ' . S_POST('bankName') ,
                    'bank_user'     => S_POST('bank_user'),
                    'note'          => S_POST('note'),
                    'status'        => 'pending',
                    'created_at'    => date('Y-m-d H:i:s')
                ];
                
                $this->usersModel->updateUser($userId, ['gold' => $user['gold'] - $gold]);
                
                $this->receiveModel->addPost('otakusic_receive', $data);
                
                echo json_encode([
                    'status'    => 'success',
                    'message'   => "Yêu cầu của bạn đã được gửi.",
                    'gold'      => $user['gold'] - $gold
                ]);
                exit;
            }
        }
    }
    
    // Handle xóa bớt yêu cầu trong user_profile
    public function deleteRequest($id, $type) {
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $data = [];
        
        switch($type){
            case 'vip':
                $this->vipModel->deletePost('otakusic_vip_requests', $id);
                break;
            case 'translator':
                $this->translatorModel->deletePost('otakusic_translator', $id);
                break;
            case 'translate':
                $this->transModel->deletePost('otakusic_translate_requests', $id);
                break;
            case 'receive':
                $receive = $this->receiveModel->getById($id);
                $this->receiveModel->deletePost('otakusic_receive', $id);
                if($receive['status'] == 'pending'){
                    $user = $this->usersModel->getUserById($userId);
                    $this->usersModel->updateUser($userId, ['gold' => $user['gold'] + $receive['gold']]);
                    $data['gold'] = $user['gold'] + $receive['gold'];
                }
                break;
            case 'group':
                $this->requestGroupModel->deletePost('otakusic_group_requests', $id);
                break;
        }
        
        echo json_encode([
            'status'    => 'success',
            'message'   => "Xóa yêu cầu thành công",
            'data'      => $data
        ]);
        exit;
    }
    
    // Lấy danh sách nhiệm vụ
    public function task() {
        header('Content-Type: application/json');
    
        $userId = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
    
        if ($userId != null) {
            $tasksList = $this->taskModel->getAllPostsByQuery(
                "otakusic_tasks AS t",
                "LEFT JOIN otakusic_user_tasks ut ON t.id = ut.task_id AND ut.user_id = ".$userId." 
                 WHERE t.status = 'active' ORDER BY ut.completed ASC",
                "t.id AS task_id, t.name, t.description, t.xp_reward, t.silver_reward, t.action_type, t.goal, ut.count_goal, t.target_url, t.type,
                IF(ut.completed IS NULL, 0, ut.completed) AS completed, ut.completed_at"
            );
            
            $this->taskModel                = new PostsModel('tasks');
            $this->userTaskModel            = new PostsModel('user_tasks');
            
            $user = $this->usersModel->getUserById($userId);
            $tasks = $this->taskModel->ListsFields("*", 'action_type = ?', ['login'], 'id DESC', 1, 20);
            
            foreach ($tasks['data'] as $task) {
                $taskId         = $task['id'];
                $goal           = (int)$task['goal'];
                $actionType     = $task['action_type'];
                $xpReward       = (int)$task['xp_reward'];
                $silverReward   = (int)$task['silver_reward'];
                $type           = $task['type'];
                $created        = $task['created_at'];
            
                $userTask   = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$userId, $taskId], 'id DESC', 1, 1)['data'][0] ?? null;
           
                if (!$userTask) {
                    if ($type === 'day') {
                        $this->userTaskModel->insert([
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'completed_at'  => date('Y-m-d H:i:s'),
                            'type'          => $type
                        ]);
                    } else if ($type === 'week') {
                        $this->userTaskModel->insert([
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'count_goal'    => 1,
                            'completed'     => 0,
                            'completed_at'  => date('Y-m-d H:i:s'),
                            'type'          => $type
                        ]);
                    }
                } else {
                    if ((int)$userTask['completed']) {
                        continue; // đã hoàn thành → bỏ qua
                    }
    
            
                    if ($type === 'week' && !(date('Y-m-d', strtotime($userTask['created_at'])) == date('Y-m-d'))) {
                        $countGoal = (int)$userTask['count_goal'];
                        if ($countGoal < $goal) {
                            $countGoal++;
                            $completed = ($countGoal >= $goal) ? 1 : 0;
            
                            $updateData = [
                                'count_goal' => $countGoal,
                                'completed' => $completed,
                                'created_at' => date('Y-m-d H:i:s'),
                            ];
                            
                            if ($completed) {
                                $updateData['completed_at'] = date('Y-m-d H:i:s');
                            }
            
                            $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], $updateData);
            
                            if ($completed) {
                                $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                                $dataTasks[] = [
                                    'user_id'       => $userId,
                                    'task_id'       => $taskId,
                                    'name'          => $task['name'],
                                    'count_goal'    => $countGoal,
                                    'completed'     => $completed,
                                    'type'          => $type
                                ];
                            }
                        }
                    }
                }
            }
            
            // Nhiệm vụ đạt mức level
            $tasksLevel = $this->taskModel->ListsFields("*", 'status = ? AND level_required > ?', ['active', 0], 'id DESC', 1, 50);
            
            $user = $this->usersModel->getUserById($user['id']);
            $userLevel = $this->levelModel->ListsFields('*', "experience_required <= ?", [$user['experience']], 'experience_required DESC', 1, 1);
            
            foreach ($tasksLevel['data'] as $task) {
                $checkUserTaskLevelExist = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$user['id'], $task['id']], 'id DESC', 1, 1);
                $userTask = $checkUserTaskLevelExist['data'][0] ?? null;

                $level = (empty((int)$userLevel['data'])) ? 0 : (int)$userLevel['data'][0]['level'];
            
                if (!$userTask) {
                    if ($level >= $task['level_required']) {
                        $countGoal = 1;
                        $completed = 1;
                        $completedAt = date('Y-m-d H:i:s');
            
                        $data = [
                            'user_id'       => $user['id'],
                            'task_id'       => $task['id'],
                            'count_goal'    => $countGoal,
                            'completed'     => $completed,
                            'completed_at'  => $completedAt,
                            'type'          => $task['type']
                        ];
            
                        $this->userTaskModel->insert($data);
            
                        // Cập nhật user xp & silver
                        $this->usersModel->updateUser($user['id'], [
                            'experience' => $user['experience'] + $task['xp_reward'],
                            'silver'     => $user['silver'] + $task['silver_reward']
                        ]);
            
                        $dataTasks[] = [
                            'user_id'       => $user['id'],
                            'task_id'       => $task['id'],
                            'name'          => $task['name'],
                            'count_goal'    => $countGoal,
                            'completed'     => $completed,
                            'type'          => $task['type']
                        ];
                    }
                }
            }
    
            echo json_encode($tasksList);
            http_response_code(200);
            exit;
        }
    
        // Trường hợp lỗi (chưa đăng nhập)
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Bạn cần đăng nhập.'
        ]);
        exit;
    }
    
    // Handle nhiệm vụ share
    public function share() {
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $slug = S_GET('slug');
        $currentUrl = manga_detail($slug); // hoặc full URL nếu cần
        
        $user = $this->usersModel->getUserById($userId);
        $tasks = $this->taskModel->ListsFields("*", 'action_type = ? OR action_type = ?', ['share_specific', 'share_any'], 'id DESC', 1, 20);
        $dataTasks = [];
        foreach ($tasks['data'] as $task) {
            $taskId         = $task['id'];
            $goal           = (int)$task['goal'];
            $actionType     = $task['action_type'];
            $xpReward       = (int)$task['xp_reward'];
            $silverReward   = (int)$task['silver_reward'];
            $type           = $task['type'];
        
            $userTask   = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$userId, $taskId], 'id DESC', 1, 1)['data'][0] ?? null;
        
            $isSpecificMatch = $actionType === 'share_specific' && strpos($task['target_url'], "/chi-tiet/{$slug}") !== false;
        
            if (!$userTask) {
                if ($actionType === 'share_specific') {
                    if ($actionType === 'share_specific' && $task['target_url'] === $currentUrl) {
                        $this->userTaskModel->insert([
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'completed_at'  => date('Y-m-d H:i:s'),
                            'type'          => $type
                        ]);
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                
                        $dataTasks[] = [
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'name'          => $task['name'],
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'type'          => $type
                        ];
                    }
                } else if ($actionType === 'share_any') {
                    $this->userTaskModel->insert([
                        'user_id'       => $userId,
                        'task_id'       => $taskId,
                        'count_goal'    => 1,
                        'completed'     => 0,
                        'completed_at'  => date('Y-m-d H:i:s'),
                        'type'          => $type
                    ]);
                }
            } else {
                if ((int)$userTask['completed']) {
                    continue; // đã hoàn thành → bỏ qua
                }
        
                if ($actionType === 'share_specific') {
                    if ($actionType === 'share_specific' && $task['target_url'] === $currentUrl){
                        $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], [
                            'count_goal' => 1,
                            'completed' => 1,
                            'completed_at' => date('Y-m-d H:i:s'),
                        ]);
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                
                        $dataTasks[] = [
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'name'          => $task['name'],
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'type'          => $type
                        ];
                    }
                }

        
                if ($actionType === 'share_any') {
                    $countGoal = (int)$userTask['count_goal'];
                    if ($countGoal < $goal) {
                        $countGoal++;
                        $completed = ($countGoal >= $goal) ? 1 : 0;
        
                        $updateData = [
                            'count_goal' => $countGoal,
                            'completed' => $completed,
                        ];
                        if ($completed) {
                            $updateData['completed_at'] = date('Y-m-d H:i:s');
                        }
        
                        $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], $updateData);
        
                        if ($completed) {
                            $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                            $dataTasks[] = [
                                'user_id'       => $userId,
                                'task_id'       => $taskId,
                                'name'          => $task['name'],
                                'count_goal'    => $countGoal,
                                'completed'     => $completed,
                                'type'          => $type
                            ];
                        }
                    }
                }
            }
        }
        
        // Nhiệm vụ đạt mức level
        $tasksLevel = $this->taskModel->ListsFields("*", 'status = ? AND level_required > ?', ['active', 0], 'id DESC', 1, 50);
        
        $user = $this->userModel->getById($userId);
        $userLevel = $this->levelModel->ListsFields('*', "experience_required <= ?", [$user['experience']], 'experience_required DESC', 1, 1);
        
        foreach ($tasksLevel['data'] as $task) {
            $checkUserTaskLevelExist = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$userId, $task['id']], 'id DESC', 1, 1);
            $userTask = $checkUserTaskLevelExist['data'][0] ?? null;
        
            if (!$userTask) {
                if ((int)$userLevel['data'][0]['level'] >= $task['level_required']) {
                    $countGoal = 1;
                    $completed = 1;
                    $completedAt = date('Y-m-d H:i:s');
        
                    $data = [
                        'user_id'       => $userId,
                        'task_id'       => $task['id'],
                        'count_goal'    => $countGoal,
                        'completed'     => $completed,
                        'completed_at'  => $completedAt,
                        'type'          => $task['type']
                    ];
        
                    $this->userTaskModel->insert($data);
        
                    // Cập nhật user xp & silver
                    $this->usersModel->updateUser($userId, [
                        'experience' => $user['experience'] + $task['xp_reward'],
                        'silver'     => $user['silver'] + $task['silver_reward']
                    ]);
        
                    $dataTasks[] = [
                        'user_id'       => $userId,
                        'task_id'       => $task['id'],
                        'name'          => $task['name'],
                        'count_goal'    => $countGoal,
                        'completed'     => $completed,
                        'type'          => $task['type']
                    ];
                }
            }
        }

        $response = [
            'status' => 'success',
            'tasks' => $dataTasks
        ];

        echo json_encode($response);
    }
    
    // Handle nhiệm vụ search
    public function search() {
        $userId = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $keyword = S_GET('keyword');
        $currentUrl = $keyword; // hoặc full URL nếu cần
        
        $user = $this->usersModel->getUserById($userId);
        $tasks = $this->taskModel->ListsFields("*", 'action_type = ? AND target_url = ?', ['search', $keyword], 'id DESC', 1, 20);
        $dataTasks = [];
        foreach ($tasks['data'] as $task) {
            $taskId         = $task['id'];
            $goal           = (int)$task['goal'];
            $actionType     = $task['action_type'];
            $xpReward       = (int)$task['xp_reward'];
            $silverReward   = (int)$task['silver_reward'];
        
            $userTask = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$userId, $taskId], 'id DESC', 1, 1)['data'][0] ?? null;
        
        
            if (!$userTask) {
                if ($task['target_url'] === $currentUrl) {
                        $this->userTaskModel->insert([
                            'user_id' => $userId,
                            'task_id' => $taskId,
                            'count_goal' => 1,
                            'completed' => 1,
                            'completed_at' => date('Y-m-d H:i:s'),
                        ]);
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                
                        $dataTasks[] = [
                            'user_id' => $userId,
                            'task_id' => $taskId,
                            'name' => $task['name'],
                            'count_goal' => 1,
                            'completed' => 1,
                        ];
                    }
            } else {
                if ((int)$userTask['completed']) {
                    continue; // đã hoàn thành → bỏ qua
                }
        
                if ($actionType === 'share_specific') {
                    if ($task['target_url'] === $currentUrl){
                        $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], [
                            'count_goal' => 1,
                            'completed' => 1,
                            'completed_at' => date('Y-m-d H:i:s'),
                        ]);
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                
                        $dataTasks[] = [
                            'user_id' => $userId,
                            'task_id' => $taskId,
                            'name' => $task['name'],
                            'count_goal' => 1,
                            'completed' => 1,
                        ];
                    }
                }
            }
        }

        $response = [
            'status' => 'success',
            'tasks' => $dataTasks
        ];

        echo json_encode($response);
    }
    
    // Lấy thông báo cho yêu cầu nâng cấp vip
    public function checkNew() {
        $fields = '*';
        $where = 'status = ? AND is_seen = 0';
        $params = ['pending'];
        $order = 'created_at DESC';
        $limit = 1;
    
        $new = $this->vipModel->ListsFields($fields, $where, $params, $order, 1, $limit);
    
        $hasNew = isset($new['data']) && is_array($new['data']) && count($new['data']) > 0;
    
        if ($hasNew) {
            $firstItem = $new['data'][0];
            $id = $firstItem['id'] ?? null;
    
            echo json_encode([
                'has_new' => true,
                'last_id' => $id,
            ]);
        } else {
            echo json_encode([
                'has_new' => false,
                'last_id' => null,
            ]);
        }
    
        exit;
    }

    // Lấy thông báo cho yêu cầu dịch truyện
    public function checkNewTranslate() {
        $fields = '*';
        $where = 'status = ? AND is_seen = 0';
        $params = ['pending'];
        $order = 'created_at DESC';
        $limit = 1;
    
        $new = $this->transModel->ListsFields($fields, $where, $params, $order, 1, $limit);
    
        $hasNew = isset($new['data']) && is_array($new['data']) && count($new['data']) > 0;
    
        if ($hasNew) {
            $firstItem = $new['data'][0];
            $id = $firstItem['id'] ?? null;
    
            echo json_encode([
                'has_new' => true,
                'last_id' => $id,
            ]);
        } else {
            echo json_encode([
                'has_new' => false,
                'last_id' => null,
            ]);
        }
    
        exit;
    }
    
    // Lấy thông báo cho yêu cầu trở thành dịch giả
    public function checkNewTranslator() {
        $fields = '*';
        $where = 'status = ? AND is_seen = 0';
        $params = ['pending'];
        $order = 'created_at DESC';
        $limit = 1;
    
        $new = $this->translatorModel->ListsFields($fields, $where, $params, $order, 1, $limit);
    
        $hasNew = isset($new['data']) && is_array($new['data']) && count($new['data']) > 0;
    
        if ($hasNew) {
            $firstItem = $new['data'][0];
            $id = $firstItem['id'] ?? null;
    
            echo json_encode([
                'has_new' => true,
                'last_id' => $id,
            ]);
        } else {
            echo json_encode([
                'has_new' => false,
                'last_id' => null,
            ]);
        }
    
        exit;
    }

    // Check thông báo của yêu cầu nâng cấp vip đã đọc
    public function markvipread() {
        // Gọi hàm update nhiều bản ghi cùng lúc
        $this->vipModel->editAllPost('otakusic_vip_requests' , ['is_seen' => 1]);
    
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Check thông báo của yêu cầu dịch truyện đã đọc
    public function marktransread() {
        // Gọi hàm update nhiều bản ghi cùng lúc
        $this->vipModel->editAllPost('otakusic_translate_requests' , ['is_seen' => 1]);
    
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Check thông báo của yêu cầu trở thành dịch giả đã đọc
    public function marktranslatorread(){
        // Gọi hàm update nhiều bản ghi cùng lúc
        $this->translatorModel->editAllPost('otakusic_translator' , ['is_seen' => 1]);
    
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Check người dùng có sở hữu khunng chưa
    public function checkUserOwnsFrame($userId, $frameKey) {
        $userFrame = $this->userFrameModel->ListsFields('*', " user_id = ? AND frame_key = ?", [$userId, $frameKey], "", 1, 1);

        return !empty($userFrame['data']) ? true : false;
    }
    
    // Hiển thị thông báo khi phiên đấu giá kết thúc
    public function notification() {
        header('Content-Type: application/json');
        $user_id = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        if($user_id){
            $notifications = $this->notificationModel->ListsFields("*", "user_id = ?", [$user_id], "id DESC", 1, 100);
            
            foreach($notifications['data'] as $notification){
                $this->notificationModel->editPost("otakusic_notifications", $notification['id'], ['is_read' => 1]);
            }
            
            echo json_encode($notifications['data'] ?? []);
            exit;
        }
        
        
        echo json_encode([]);
        exit;
    }
    
    // Hiển thị thông báo khi phiên đấu giá kết thúc
    public function newNotification() {
        header('Content-Type: application/json');
        $user_id = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        if($user_id){
            $notifications = $this->notificationModel->ListsFields("*", "user_id = ? AND is_read = ?", [$user_id, 0], "id DESC", 1, 100);
            
            echo json_encode($notifications['data'] ?? []);
            exit;
        }
        
        
        echo json_encode([]);
        exit;
    }
    
    

    // Người dùng đăng trạng thái
    public function note() {
        header('Content-Type: application/json');
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $user = $this->usersModel->getUserById($user_id);
        // Kiểm tra đăng nhập
        if (!$user_id) {
            echo json_encode([
                'status'    => 'error',
                'message'   => 'Bạn chưa đăng nhập.'
            ]);
            exit;
        }
        
        // Kiểm tra request method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'status'    => 'error',
                'message'   => 'Phương thức không hợp lệ.'
            ]);
            exit;
        }
        
        // Lấy nội dung note
        $note = trim($_POST['content'] ?? '');
        
        // Giới hạn tối đa 100 ký tự
        if (mb_strlen($note) > 50) {
            echo json_encode([
                'status'    => 'error',
                'message'   => 'Nội dung không được nhiều hơn 50 ký tự.'
            ]);
            exit;
        }
        
        // Kiểm tra rỗng
        if ($note === '') {
            echo json_encode([
                'status'    => 'error',
                'message'   => 'Nội dung không được để trống.'
            ]);
            exit;
        }
        
        $checkExist = $this->userNoteModel->ListsFields("id", "user_id = ?", [$user_id], 1, 1);
        
        if(empty($checkExist['data'])){
            $frame = $this->frameModel->getByField('picture', $user['frame']);
         
            $id = $this->userNoteModel->addPost('otakusic_user_note', [
                'user_id'   => $user_id,
                'note'      => $note,
                'fullname'  => $user['fullname'],
                'avatar'    => $user['avatar'] ?? 'default.jpg',
                'frame'     => $user['frame'] ?? 'default.png',
                'shape'     => $frame['shape'] ?? 'circle',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            echo json_encode([
                'status'    => 'success',
                'note'      => $note,
                'id'        => $id,
                'fullname'  => $user['fullname'],
                'avatar'    => $user['avatar'] ?? 'default.jpg',
                'frame'     => $user['frame'] ?? 'default.png',
                'shape'     => $frame['shape'] ?? 'circle',
                'message'   => 'Đăng trạng thái thành công!!!'
            ]);
        } else {
            echo json_encode([
                'status'    => 'error',
                'message'   => 'Bạn đã đăng trạng thái trong 24h rồi.'
            ]);
        }

    }
    
    // Lấy danh sách trạng thái
    public function listNotes() {
        header('Content-Type: application/json');
    
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
    
        $where = "";
        $params = [];
        $order = "pin DESC, created_at DESC";
    
        if ($user_id) {
            $order = "CASE WHEN user_id = ? THEN 0 ELSE 1 END, created_at DESC";
            $params[] = $user_id;
        }
    
        $notes = $this->userNoteModel->ListsFields("*", $where, $params, $order, 1, 1000);
        
        foreach ($notes['data'] as &$note) {
            // Mặc định chưa like
            $note['liked'] = false;
        
            // Nếu user đã đăng nhập
            if ($user_id) {
                $liked = $this->userNoteLikeModel->ListsFields('id', 'note_id = ? AND user_id = ?', [$note['id'], $user_id], '', 1, 1);
                $note['liked'] = !empty($liked['data']);
            }
        }
            
        echo json_encode([
            'status' => 'success',
            'data' => $notes['data']
        ]);
    }

    // Handle xóa note
    public function deleteNote($id) {
        header('Content-Type: application/json');
        $note = $this->userNoteModel->getById($id);
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        if($note['user_id'] != $user_id){
            echo json_encode([
                'status'    => 'error',
                'message'   => "Bạn không phải người tạo trạng thái này",
            ]);
            exit;
        }
        
        if(!empty($note)){
            $this->userNoteModel->deletePost('otakusic_user_note', $id);
            echo json_encode([
                'status'    => 'success',
                'message'   => "Xóa trạng thái thành công!!!",
            ]);
            exit;
        } else {
            echo json_encode([
                'status'    => 'error',
                'message'   => "Trạng thái không tồn tại!!!",
            ]);
            exit;
        }
    }
    
    // Tặng frame khi lần đầu đăng ký
    public function firstLogin() {
        $userId = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        $response = [];
        
        if(!empty($userId)){
            $user = $this->usersModel->getUserById($userId);
            $frame = $this->frameModel->getById(14);
            
            if($user['first_login'] == 0){
                $response = [
                    'status'    => 'success',
                    'frame'    => $frame ?? [],
                ];
                
                $this->usersModel->updateUser($userId, ['first_login' => 1]);
            }
        }
        
        echo json_encode($response);
    }
    
    public function toggleLike($noteId) {
        header('Content-Type: application/json; charset=utf-8');

        $userId = $_SESSION['user_id'] ?? $_COOKIE['otakusic_amme'] ?? null;
    
        if (!$userId) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn chưa đăng nhập!']);
            return;
        }
    
        // Kiểm tra nếu đã like
        $liked = $this->userNoteLikeModel->ListsFields(
            'id, user_id, note_id',
            'note_id = ? AND user_id = ?',
            [$noteId, $userId],
            'id DESC',
            1,
            1
        );
    
        if (!empty($liked['data'])) {
            // Bỏ like
            $this->userNoteLikeModel->deletePost('otakusic_user_note_likes', $liked['data'][0]['id']);
        } else {
            // Thả like
            $this->userNoteLikeModel->insert([
                'note_id' => $noteId,
                'user_id' => $userId,
            ]);
        }
    
        // Lấy lại danh sách like mới sau thao tác
        $likeData = $this->userNoteLikeModel->ListsFields(
            'id, user_id, note_id',
            'note_id = ?',
            [$noteId],
            'id DESC',
            1,
            1000
        );
    
        // Kiểm tra lại người dùng hiện tại có like không
        $isLiked = $this->userNoteLikeModel->ListsFields(
            'id',
            'note_id = ? AND user_id = ?',
            [$noteId, $userId],
            'id DESC',
            1,
            1
        );
    
        // Cập nhật tổng số like trong bảng note
        $this->userNoteLikeModel->editPost('otakusic_user_note', $noteId, [
            'like' => count($likeData['data'])
        ]);
    
        echo json_encode([
            'status' => 'success',
            'liked' => !empty($isLiked['data']),
            'likeCount' => count($likeData['data']),
        ]);
    }
    
    // Controller: UserController.php
    public function readChapter() {
        $data = json_decode(file_get_contents('php://input'), true);
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'] ?? null;
    
        if (!$user_id || empty($data['chapter_slug']) || empty($data['manga_slug'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }
    
        // Lưu vào bảng user_read_chapter nếu chưa có
        $checkExist = $this->userReadChapterModel->ListsFields(
                "user_id, id", "user_id = ? AND chapter_slug = ? AND manga_slug = ?",
                [$user_id, $data['chapter_slug'], $data['manga_slug']],
                'user_id DESC',
                1,
                1
            );
            
        if(empty($checkExist['data'])){
            $this->userReadChapterModel->insert([
                'user_id' => $user_id,
                'chapter_slug' => $data['chapter_slug'],
                'manga_slug' => $data['manga_slug'],
                'read_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $this->userReadChapterModel->editPost('otakusic_user_read_chapter', $checkExist['data'][0]['id'], [
                'read_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        echo json_encode(['success' => true]);
        
    }

    public function rewardUpdateBonus() {
        $input = json_decode(file_get_contents('php://input'), true);
        $user_id = (int) ($input['user_id'] ?? 0);
    
        if (!$user_id) {
            echo json_encode(['success' => false, 'message' => 'Thiếu user_id']);
            return;
        }
    
        // Kiểm tra user
        $user = $this->usersModel->getUserById($user_id);
        if (!$user || $user['is_reward']) {
            echo json_encode(['success' => false, 'message' => 'Không hợp lệ hoặc đã nhận thưởng']);
            return;
        }
    
        // Cộng xu bạc và cập nhật is_reward
        $this->usersModel->updateUser($user_id, [
            'silver' => $user['silver'] + 250,
            'is_reward' => 1
        ]);
        
        $this->notificationModel->insert(['user_id' => $user_id, 'message' => 'Quà cập nhật: 250 xu bạc', 'type' => 'notification', 'is_read' => 0]);
    
        echo json_encode(['success' => true]);
    }

    public function event()
    {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
    
        header('Content-Type: application/json; charset=utf-8');
    
        $userId = $_SESSION['user_id'] ?? $_COOKIE['otakusic_amme'] ?? null;
    
        if (!$userId) {
            echo json_encode(["success" => false,  'message' => "Bạn chưa đăng nhập"]);
            die;
        }
    
        $data = $this->eventModel->ListsFields('*', 'user_id = ?', [$userId], 'id ASC', 1, 20);
    
        $eventStart = "2025-09-01";
        $today = new \DateTime();
        $start = new \DateTime($eventStart);
        $diff = $start->diff($today)->days + 1;
    
        if ($today < $start) {
            $todayDay = 0;
        } elseif ($diff > 14) {
            $todayDay = 14;
        } else {
            $todayDay = $diff;
        }
    
        // Rewards
        $rewards = [
            1 => ["type" => "silver", "amount" => 100],
            2 => ["type" => "silver", "amount" => 100],
            3 => ["type" => "silver", "amount" => 100],
            4 => ["type" => "silver", "amount" => 200],
            5 => ["type" => "silver", "amount" => 100],
            6 => ["type" => "silver", "amount" => 100],
            7 => ["type" => "silver", "amount" => 7500],
            8 => ["type" => "silver", "amount" => 100],
            9 => ["type" => "silver", "amount" => 100],
            10 => ["type" => "silver", "amount" => 100],
            11 => ["type" => "silver", "amount" => 100],
            12 => ["type" => "silver", "amount" => 100],
            13 => ["type" => "silver", "amount" => 100],
            14 => ["type" => "frame", "frame_key" => "thuy-thiet"],
        ];
    
        // Conditions
        $conditions = [];
        for ($day = 1; $day <= 14; $day++) {
            if (in_array($day, [7, 14])) {
                // Kiểm tra đã đăng bài hôm nay
                $hasPosted = $this->userNoteModel->ListsFields(
                    '*',
                    'user_id = ? AND DATE(created_at) = ?',
                    [$userId, date('Y-m-d')],
                    'id ASC',
                    1,
                    1
                );
                $hasPostData = $hasPosted['data'] ?? [];
                
                
        
                // Kiểm tra số ngày đăng nhập liên tục
                $loginStreak = count($data['data']); // Giả sử bạn có hàm này
                $requiredStreak = $day; // 7 cho ngày 7, 14 cho ngày 14
        
                $conditions[$day] = [
                    "type" => "post_status",
                    "completed" => !empty($hasPostData) && $loginStreak >= $requiredStreak - 1,
                    "login_streak" => $loginStreak,
                    "required_streak" => $requiredStreak - 1
                ];
            } else {
                // Các ngày bình thường vẫn giữ read/comment
                $requiredRead = 2 + $day;
                $requiredComment = 2;
        
                $commentCount = $this->cmtInfoModel->ListsFields(
                    '*',
                    "user_id = ? AND DATE(created_at) = ?",
                    [$userId, date('Y-m-d')],
                    'created_at DESC',
                    1,
                    50
                );
                $commentData = $commentCount['data'] ?? [];
        
                $readCount = $this->userReadChapterModel->ListsFields(
                    '*',
                    "user_id = ? AND DATE(read_at) = ?",
                    [$userId, date('Y-m-d')],
                    'read_at DESC',
                    1,
                    50
                );
                $readData = $readCount['data'] ?? [];
        
                $conditions[$day] = [
                    "type" => "read_comment",
                    "required_read" => $requiredRead,
                    "required_comment" => $requiredComment,
                    "progress_read" => count($readData),
                    "progress_comment" => count($commentData),
                    "completed" => (count($readData) >= $requiredRead && count($commentData) >= $requiredComment),
                ];
            }
        }

    
        echo json_encode([
            'success' => true,
            'data' => $data['data'] ?? [],
            "event_start" => $eventStart,
            "today_day" => $todayDay,
            "reward" => $rewards,
            "conditions" => $conditions
        ], JSON_UNESCAPED_UNICODE);
    }


    
    public function claim()
    {
        header("Content-Type: application/json");
        
        $userId = $_SESSION['user_id'] ?? $_COOKIE['otakusic_amme'] ?? null;
        $input = json_decode(file_get_contents("php://input"), true);
        $day_number = intval($input['day_number'] ?? 0);
        $frame_key  = $input['frame_key'] ?? null;
        
        if ($day_number < 1 || $day_number > 14) {
            echo json_encode(["success" => false, "message" => "Ngày không hợp lệ"]);
            exit;
        }
        
        date_default_timezone_set("Asia/Ho_Chi_Minh"); // múi giờ Việt Nam
        $currentHour = date("H"); // lấy giờ hiện tại (0–23)
        
        if ($currentHour < 7) {
            echo json_encode([
                "success" => false,
                "message" => "Chỉ có thể nhận thưởng sau 7h sáng."
            ]);
            exit;
        }
        
        // Lấy toàn bộ comment (giống code bạn có)
        $exists = $this->eventModel->ListsFields('*', 'user_id = ? AND day_number = ?', [$userId, $day_number], 'id ASC', 1, 1);
        
        if ($exists['data']) {
            echo json_encode(["success" => false, "message" => "Bạn đã nhận ngày này rồi"]);
            exit;
        } 
        
        $rewards = [
            1 => ["type" => "silver", "amount" => 100],
            2 => ["type" => "silver", "amount" => 100],
            3 => ["type" => "silver", "amount" => 100],    
            4 => ["type" => "silver", "amount" => 200],
            5 => ["type" => "silver", "amount" => 100],
            6 => ["type" => "silver", "amount" => 100],
            7 => ["type" => "silver", "amount" => 7500],
            8 => ["type" => "silver", "amount" => 100],
            9 => ["type" => "silver", "amount" => 100],
            10 => ["type" => "silver", "amount" => 100],
            11 => ["type" => "silver", "amount" => 100],
            12 => ["type" => "silver", "amount" => 100],
            13 => ["type" => "silver", "amount" => 100],
            14 => ["type" => "frame", "frame_key" => "thuy-thiet"],
        ];
        
        $reward = $rewards[$day_number] ?? null;

        if (!$reward) {
            echo json_encode(["success" => false, "message" => "Ngày nhận thưởng không hợp lệ"]);
            exit;
        }
        
        $eventStart = "2025-09-01";
        $today = new \DateTime();
        $start = new \DateTime($eventStart);
        $diff = $start->diff($today)->days + 1; 
        
        if ($today < $start) {
            $todayDay = 0; // chưa bắt đầu
        } elseif ($diff > 14) {
            $todayDay = 14; // sự kiện kết thúc
        } else {
            $todayDay = $diff; // ngày sự kiện hiện tại
        }
        
        if(!empty($frame_key) && $todayDay < 14){
            echo json_encode(["success" => false, "message" => "Chưa đến ngày nhận khung"]);
            exit;
        }
        
        if (in_array($todayDay, [7, 14])) {
            $hasPosted = $this->userNoteModel->ListsFields(
                '*',
                'user_id = ? AND DATE(created_at) = ?',
                [$userId, date('Y-m-d')],
                'id ASC',
                1,
                1
            );
            $hasPostData = $hasPosted['data'] ?? [];

            if(empty($hasPostData)){
                echo json_encode(["success" => false, "message" => "Bạn chưa đăng trạng thái cho hôm nay"]);
                exit;
            }
        }
        
        $data = $this->eventModel->ListsFields('*', 'user_id = ?', [$userId], 'id ASC', 1, 20);
        if ($diff == 7 && (count($data['data']) < 6)) {
            echo json_encode(["success" => false, "message" => "Bạn không đăng nhập đủ số ngày"]);
            exit;
        }
        
        if ($diff == 14 && (count($data['data']) < 13)) {
            echo json_encode(["success" => false, "message" => "Bạn không đăng nhập đủ số ngày"]);
            exit;
        }
        
        $userInfo = $this->usersModel->getUserById($userId);
        
        switch ($reward["type"]) {
            case "silver":
                $this->usersModel->updateUser($userId, ['silver' => $userInfo['silver'] + $reward["amount"]]);
                break;
        
            case "gold":
                $this->usersModel->updateUser($userId, ['gold' => $userInfo['gold']  + $reward["amount"]]);
                break;
        
            case "frame":
                $this->userFrameModel->insert(['user_id' => $userId, 'frame_key' => $frame_key]);
                break;
        }
        
        $this->eventModel->insert([
            'user_id'       => $userId,
            'day_number'    => $day_number,
            'claimed_at'    => date('Y-m-d H:i:s'),
        ]);
       
        // Trả JSON: rows cho tbody, fixed cho placeholder ngoài table
        echo json_encode([
            "success" => true,
            "message" => "Nhận quà thành công",
            "day_number" => $day_number,
            "reward" => $reward
        ]);
        exit;
    }



}
