<?php

namespace App\Controllers\Api;

use System\Core\BaseController;
use App\Models\PostsModel;
use System\Libraries\Session;
use App\Models\UsersModel;

class MangaController extends BaseController
{
    protected $mangaModel;
    protected $chapterModel;
    protected $commentModel;
    protected $contentModel;
    protected $reportModel;
    protected $userModel;
    protected $usersModel;
    protected $groupModel;
    protected $userGroupModel;
    protected $taskModel;
    protected $userTaskModel;
    protected $ratingModel;
    protected $levelModel;
    protected $cardModel;
    protected $notificationModel;
    protected $frameModel;
    protected $cardHistoryModel;
    protected $userReadChapterModel;
    
    public function __construct() {
        $this->mangaModel           = new PostsModel('manga');
        $this->chapterModel         = new PostsModel('chapters');
        $this->commentModel         = new PostsModel('comments');
        $this->contentModel         = new PostsModel('user_cotent');
        $this->reportModel          = new PostsModel('report');
        $this->userTaskModel        = new PostsModel('user_tasks');
        $this->taskModel            = new PostsModel('tasks');
        $this->userModel            = new PostsModel('user');
        $this->usersModel           = new UsersModel();
        $this->groupModel           = new PostsModel('group');
        $this->userGroupModel       = new PostsModel('user_group');
        $this->userReadChapterModel       = new PostsModel('user_read_chapter');
        $this->ratingModel          = new PostsModel('rating');
        $this->levelModel           = new PostsModel('level');
        $this->cardModel            = new PostsModel('card');
        $this->cardHistoryModel     = new PostsModel('card_history');
        $this->frameModel           = new PostsModel('frames');
        $this->notificationModel    = new PostsModel('notifications');
        load_helpers(['frontend']);
    }

    public function view($slug, $chapter_id = null) {
        $manga = $this->mangaModel->getBySlug($slug);
        $userId = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        $this->mangaModel->editPostTable($slug, ['view_count' => $manga['view_count'] + 1, 'view_fake' => $manga['view_fake'] + 1]);
        
        if($chapter_id != null){
            $currentChapter = $this->chapterModel->getById($chapter_id);
            $this->chapterModel->editPost('otakusic_chapters', $currentChapter['id'], ['view' => $currentChapter['view'] + 1]);
        }
        
        
        if(!empty($userId)){
            $user = $this->userModel->getById($userId);
            $this->userModel->editPost('otakusic_user', $userId, ['silver' => $user['silver'] + 1, 'read_count' => $user['read_count'] + 1]);
            
            // // Translator
            // if(($manga['read_count'] + 1) * 100 == 1000 && $manga['updated_role'] == 'translator'){
            //     $this->mangaModel->editPost('otakusic_manga', $manga['id'], ['read_count' => 0]);
                
            //     $translator = $this->usersModel->getUserById($manga['created_by']);
            //     $this->userModel->editPost('otakusic_user', $manga['created_by'], ['cash' => $translator['cash'] + 17000]);
            // }
            
            // Reference
            if($user['read_count'] + 1 == 10){
                // user Reference
                $userReference = $this->usersModel->getUserByUserkey($user['reference_key']);
                if ($userReference) {
                    // Đếm số người được userReference giới thiệu
                    $referenceCount = $this->userModel->ListsFields('*', 'reference_key = ?', [$user['reference_key']], 'id DESC', 1, 100); // Cần thêm hàm này
                    $referenceCount = count($referenceCount['data']);
                    // Xác định % cộng thêm
                    $bonusPercent = 0;
                    if ($referenceCount >= 40) {
                        $bonusPercent = 40;
                    } elseif ($referenceCount >= 30) {
                        $bonusPercent = 30;
                    } elseif ($referenceCount >= 20) {
                        $bonusPercent = 20;
                    } elseif ($referenceCount >= 10) {
                        $bonusPercent = 10;
                    }
            
                    // Cộng bạc (silver) + bonus %
                    $silverBonus = 1 + (1 * $bonusPercent / 100);
                    $newSilver = $userReference['silver'] + $silverBonus;
            
                    // Cập nhật silver và reset read_count
                    $this->userModel->editPost('otakusic_user', $userReference['id'], ['silver' => $newSilver]);
                }
                $this->userModel->editPost('otakusic_user', $userId, ['read_count' => 0]);
            }
            
            // Bang hội
            $userInGroup = $this->userGroupModel->ListsFields("*", 'user_id = ?', [$userId], 'id DESC', 1, 1);
            
            if(!empty($userInGroup['data'])){
                $this->userGroupModel->editPost('otakusic_user_group', $userInGroup['data'][0]['id'], [
                    'contribute'    => $userInGroup['data'][0]['contribute'] + 2,
                ]);
                
                $group = $this->groupModel->ListsFields("*", 'id = ?', [$userInGroup['data'][0]['group_id']], 'id DESC', 1, 1);
                $this->groupModel->editPost('otakusic_group', $userInGroup['data'][0]['group_id'], [
                    'point'    => $group['data'][0]['point'] + 2,
                ]);
            }
            
            // Nhiệm vụ
            $tasks = $this->taskModel->ListsFields("*", 'status = ? AND (action_type = ? OR action_type = ?)', ['active', 'read_specific', 'read_any'], 'id DESC', 1, 50);
            $dataTasks = [];
            foreach ($tasks['data'] as $task) {
                $taskId         = $task['id'];
                $goal           = (int)$task['goal'];
                $actionType     = $task['action_type'];
                $xpReward       = (int)$task['xp_reward'];
                $silverReward   = (int)$task['silver_reward'];
                $type           = $task['type'];
            
                // Nếu là read_specific nhưng story_id không khớp thì bỏ qua
                if ($actionType === 'read_specific' && strpos($task['target_url'], "/chi-tiet/{$slug}") === false) {
                    continue;
                }
            
                // Bước 2: Kiểm tra user đã có nhiệm vụ chưa
                $checkUserTaskExist = $this->userTaskModel->ListsFields("*", 'user_id = ? AND task_id = ?', [$userId, $taskId], 'id DESC', 1, 1);
                $userTask = $checkUserTaskExist['data'][0] ?? null;
                if (!$userTask) {
                    // Chưa có user_task: tạo mới
                    $countGoal = 1;
                    $completed = ($goal <= 1) ? 1 : 0;
                    $completedAt = $completed ? date('Y-m-d H:i:s') : null;
            
                    $data = [
                        'user_id'       => $userId,
                        'task_id'       => $taskId,
                        'count_goal'    => $countGoal,
                        'completed'     => $completed,
                        'type'          => $type
                    ];
                    
                    if($completed == 1){
                        $dataTasks[] = [
                            'user_id'       => $userId,
                            'task_id'       => $taskId,
                            'name'          => $task['name'],
                            'count_goal'    => $countGoal,
                            'completed'     => $completed,
                            'type'          => $type
                        ];
                    }
                    
                    
                    $this->userTaskModel->insert($data);
                    
                    if ($completed) {
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                    }
                } else {
                    // Đã có user_task, cập nhật nếu cần
                    $countGoal = (int)$userTask['count_goal'];
                    $completed = (int)$userTask['completed'];
            
                    if ($completed) continue; // Đã hoàn thành → bỏ qua
            
                    if ($actionType === 'read_any') {
                        if ($countGoal < $goal) {
                            $countGoal++;
                            $completed      = ($countGoal >= $goal) ? 1 : 0;
                            $completedAt    = $completed ? date('Y-m-d H:i:s') : null;
                            
                            $data = [
                                'count_goal'    => $countGoal,
                                'completed'     => $completed,
                                'completed_at'  => $completedAt,
                                'type'          => $type
                            ];
                            
                            
                            
                            $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], $data);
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
            
                    // Với read_specific, bạn có thể đánh dấu completed = 1 luôn
                    if ($actionType === 'read_specific') {
                        $data = [
                            'count_goal'    => 1,
                            'completed'     => 1,
                            'completed_at'  => date('Y-m-d H:i:s'),
                            'type'          => $type
                        ];
                        
                        $dataTasks[] = [
                            'user_id'       => $userId,
                            'task_id'       => $userTask['id'],
                            'name'          => $task['name'],
                            'count_goal'    => 1,
                            'completed'     => 1,    
                            'type'          => $type
                        ];
                        
                        $this->usersModel->updateUser($userId, ['experience' => $user['experience'] + $xpReward, 'silver' => $user['silver'] + $silverReward]);
                        $this->userTaskModel->editPost('otakusic_user_tasks', $userTask['id'], $data);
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
            
            $card = $this->cardModel->ListsFields("*", 'id = ?', ['4'], 'RAND()', 1, 1);
            

            $roll = mt_rand(100, 10000) / 100; // random từ 0,1 đến 100.00
            
            if (!empty($card['data'])) {
                if ($roll <= $card['data'][0]['rate'] && $card['data'][0]['stock'] > 1) {
                    $reward = $card['data'][0];
            
                    $this->cardHistoryModel->insert([
                        'user_id'       => $userId,
                        'username'      => $user['username'],
                        'fullname'      => $user['fullname'],
                        'card_id'       => $card['data'][0]['id'],
                        'card_value'    => $card['data'][0]['reward'],
                        'card_name'     => $card['data'][0]['name'],
                        'created_at'    => date('Y-m-d H:i:s')
                    ]);
                    $this->cardModel->editPost('otakusic_card', $card['data'][0]['id'], ['stock' => $card['data'][0]['stock'] - 1]);
                    $this->userModel->editPost('otakusic_user', $userId, ['gold' => $user['gold'] + $card['data'][0]['reward']]);
                    $this->notificationModel->insert(['user_id' => $userId, 'message' => 'Bạn vừa nhận được ' . $card['data'][0]['reward'] . ' vàng từ đọc truyện.' , 'type' => 'notification', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s')]);
                }
            }
        }
        
        // if($userId == 13){
        //     $card = $this->cardModel->ListsFields("*", 'id = ?', ['3'], 'RAND()', 1, 1);
        //     $reward = $card['data'][0];
            
        //     $this->cardHistoryModel->insert([
        //         'user_id'       => $userId,
        //         'username'      => $user['username'],
        //         'fullname'      => $user['fullname'],
        //         'card_id'       => $card['data'][0]['id'],
        //         'card_value'    => $card['data'][0]['reward'],
        //         'card_name'     => $card['data'][0]['name'],
        //         'created_at'    => date('Y-m-d H:i:s')
        //     ]);
            
        //     $this->cardModel->editPost('otakusic_card', $card['data'][0]['id'], ['stock' => $card['data'][0]['stock'] - 1]);
        //     $this->userModel->editPost('otakusic_user', $userId, ['gold' => $user['gold'] + $card['data'][0]['reward']]);
        //     $this->notificationModel->insert(['user_id' => $userId, 'message' => 'Bạn vừa nhận được ' . $card['data'][0]['reward'] . ' vàng từ đọc truyện.' , 'type' => 'notification', 'is_read' => 0, 'created_at' => date('Y-m-d H:i:s')]);
        // }

        
        
        $response = [
            'status'    => 'success',
            'message'   => 'Cập nhật view thành công!!!',
            'data'      => [
                    'id'    => $manga['id'],
                    'name'  => $manga['name'],
                ],
            'tasks' => $dataTasks ?? '',
            'reward'    => $reward ?? [],
        ];

        echo json_encode($response);
    }
    
    public function getView(){
        $id = $_GET['id'] ?? null;
        $manga = $this->mangaModel->getById($id);
        
        echo json_encode([
            'success' => true,
            'view' => number_format(htmlspecialchars($manga['view_fake']))
        ]);
    }
    
    public function allComment($slug, $chapterSlug = null) {
        header('Content-Type: application/json');
        $limit = $_GET['limit'] ?? 5;
        $page = $_GET['page'] ?? 1;
        $fields = '*';

        $where = 'status = ? AND manga_slug = ?';
        $params = ['approved', $slug];
    
        if ($chapterSlug != null) {
            $where .= ' AND chapter_slug = ?';
            $params[] = $chapterSlug;
        }
    
        $comment = $this->commentModel->ListsFields($fields, $where, $params, 'created_at DESC', $page, $limit);
        $total  = $this->commentModel->countPostsWhere('*', $where, $params);

      
        echo json_encode([
            'status' => 'success',
            'message' => 'Lấy bình luận thành công!',
            'data' => $comment['data'],
            'is_next' => $comment['is_next'],
            'page' => $comment['page'],
            'total' => $total,
        ]);
    }

    public function comment($manga_slug, $chapter_slug = null) {
        header('Content-Type: application/json');
        $text = $_POST['text'] ?? null;
        $parentId = $_POST['parent_id'] ?? null;
    
        if (!$text || !$manga_slug) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu dữ liệu!']);
            return;
        }
    
        $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];
        $user = $this->usersModel->getUserById($user_id);
        $manga = $this->mangaModel->getBySlug($manga_slug); // Lấy tên manga nếu cần
        
    
        $data = [
            'manga_slug' => $manga_slug,
            'chapter_slug' => $chapter_slug,
            'user_name' => $user['username'],
            'fullname' => $user['fullname'],
            'avatar' => $user['avatar'],
            'phone' => $user['phone'],
            'vip' => $user['vip'],
            'user_id' => $user_id,
            'text' => $text,
            'frame' => $user['frame'],
            'shape' => $this->frameModel->getByField('picture', $user['frame'])['shape'] ?? 'circle',
            'status' => 'approved',
            'created_at' => date('Y-m-d H:i:s'),
            'parent_id' => $parentId ?: null
        ];
    
        $id = $this->commentModel->insert($data);
        
        
        // Nếu là bình luận trả lời, gửi thông báo cho chủ comment cha
        if ($parentId) {
            $parentComment = $this->commentModel->getById($parentId); // Giả sử bạn có hàm này
    
            if ($parentComment && $parentComment['user_id'] != $user_id) {
                $notification = [
                    'user_id' => $parentComment['user_id'], // người nhận
                    'manga_name' => $manga['name'] ?? null,
                    'manga_slug' => $manga_slug,
                    'manga_thumb' => $manga['thumb_url'],
                    'chapter_slug' => $chapter_slug,
                    'message' => "{$user['fullname']} đã trả lời bình luận của bạn trong truyện {$manga['name']}",
                    'type' => 'reply',
                    'is_read' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ];
    
                $this->notificationModel->insert($notification);
            }
        }
        
        if(!empty($manga['translator'])){
            $notification = [
                'user_id' => $manga['created_by'], // người nhận
                'manga_name' => $manga['name'] ?? null,
                'manga_slug' => $manga_slug,
                    'manga_thumb' => $manga['thumb_url'],
                'chapter_slug' => $chapter_slug,
                'message' => "{$user['fullname']} đã bình luận trong truyện của bạn: {$manga['name']}",
                'type' => 'comment',
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $this->notificationModel->insert($notification);
        }
    
        echo json_encode([
            'status' => 'success',
            'data' => [
                'user_id'       => $user_id,
                'user_name'     => $user['fullname'],
                'avatar'        => $user['avatar'],
                'frame'         => $data['frame'],
                'shape'         => $this->frameModel->getByField('picture', $user['frame'])['shape'] ?? 'circle',
                'text'          => $text,
                'parent_id'     => $parentId,
                'created_at'    => date('Y-m-d H:i:s'),
                'id'            => $id // cần thêm nếu bạn muốn biết ID mới
            ]
        ]);
    }

    public function deleteComment($comment_id) {
        $result = $this->commentModel->deletePost('otakusic_comments' ,$comment_id);
        if ($result) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Xóa bình luận thành công!',
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Không thể xóa bình luận.',
            ]);
        }
    }
    
    public function morecmt($manga_slug) {
        header('Content-Type: application/json');
        // Lấy giá trị offset và limit từ URL, nếu không có thì mặc định là 0 và 3
        $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;
        $limit  = 10;

        
        
        // Thiết lập điều kiện WHERE cho truy vấn
        $where = "manga_slug = ? AND status = 'approved'";

        // Thực thi truy vấn với phân trang (sử dụng limit và offset)
        $comments = $this->commentModel->listfieldpaging('otakusic_comments', '*', $where, [$manga_slug], 'id DESC', $offset, $limit);

        if ($comments) {
            // Kiểm tra xem còn bình luận để tải không
            $hasMore = count($comments) == $limit;

            // Trả về bình luận dưới dạng JSON
            echo json_encode([
                'status'   => 'success',
                'message'  => 'Lấy bình luận thành công!',
                'data'     => $comments,
                'has_more' => $hasMore, // Nếu số bình luận trả về ít hơn limit, không còn bình luận nữa
               
            ]);
        } else {
            // Trả về thông báo lỗi nếu không có bình luận
            echo json_encode([
                'status'  => 'error',
                'message' => 'Không có bình luận nào.',
            ]);
        }
    }

    public function content($type, $manga_id){
        if(Session::has('user_id') || isset($_COOKIE['otakusic_amme'])){
            $user_id = Session::get('user_id') ?? $_COOKIE['otakusic_amme'];

            $checkExist = $this->contentModel->getPostByQuery('otakusic_user_content', " WHERE user_id = " . $user_id . " AND type = '" . $type . "' AND manga_id = '" . $manga_id . "'");
            
            if($type == 'saved'){
                if(empty($checkExist)){ // Chưa có
                    $this->contentModel->addPost('otakusic_user_content', [
                            'user_id' => $user_id,
                            'manga_id' => $manga_id,
                            'type' => $type,
                            'created_at' => date('Y-m-d H:i:s')
                        ]
                    );
                } else {
                    $this->contentModel->deletePost('otakusic_user_content', $checkExist['id']);
                }
    
                $response = [
                    'status' => 'success',
                    'message' => 'Lưu content thành công!!!',
                    
                ];
            }
            
            if($type == 'history' && $manga_id != 0){
                if(empty($checkExist)){ // Chưa có
                    $this->contentModel->addPost('otakusic_user_content', [
                            'user_id' => $user_id,
                            'manga_id' => $manga_id,
                            'type' => $type,
                            'created_at' => date('Y-m-d H:i:s')
                        ]
                    );
                } else {
                    $this->contentModel->editPost('otakusic_user_content', $checkExist['id'], [
                            'user_id' => $user_id,
                            'manga_id' => $manga_id,
                            'type' => $type,
                            'created_at' => date('Y-m-d H:i:s')
                        ]
                    );
                }
    
                $response = [
                    'status' => 'success',
                ];
            }
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Lưu content thất bại!!!',
                
            ];
        }

        echo json_encode($response);
    }
    
    public function search() {
        $keyword = trim(S_GET('q'));
        $words = array_filter(explode(' ', $keyword));
    
        $paramsFullMatch = ["%{$keyword}%", 0, 'active'];
        $fullMatchCondition = "name LIKE ? AND (latest_chapter > ? OR latest_chapter IS NOT NULL) AND status = ?";
    
        $mangasFull = $this->mangaModel->ListsFields(
            'id, name, origin_name, slug, thumb_url, view_count, view_fake, categories, status',
            $fullMatchCondition,
            $paramsFullMatch,
            "view_fake DESC",
            1,
            30
        );
    
        // Nếu không có keyword thì không cần tiếp tục
        if (empty($words)) {
            echo json_encode([
                'status' => empty($mangasFull['data']) ? 'error' : 'success',
                'data'   => $mangasFull['data'],
                'keyword' => $keyword
            ]);
            return;
        }
    
        // Tìm từng từ nếu có
        $likeConditions = [];
        $params = [];
    
        foreach ($words as $word) {
            $likeConditions[] = "(name LIKE ? OR origin_name LIKE ?)";
            $params[] = "%{$word}%";
            $params[] = "%{$word}%";
        }
    
        $wordMatchCondition = '(' . implode(' OR ', $likeConditions) . ')';
        $wordMatchCondition .= " AND (latest_chapter > ? OR latest_chapter IS NOT NULL)";
        $params[] = 0;
        $wordMatchCondition .= " AND status = ?";
        $params[] = 'active';
    
        $mangasPartial = $this->mangaModel->ListsFields(
            'id, name, origin_name, slug, thumb_url, view_count, view_fake, categories, status',
            $wordMatchCondition,
            $params,
            "view_fake DESC",
            1,
            100 // lấy nhiều để xử lý trùng
        );
    
        // Gộp 2 kết quả, ưu tiên full match
        $seenIds = [];
        $merged = [];
    
        foreach ($mangasFull['data'] as $manga) {
            $merged[] = $manga;
            $seenIds[$manga['id']] = true;
        }
    
        foreach ($mangasPartial['data'] as $manga) {
            if (!isset($seenIds[$manga['id']])) {
                $merged[] = $manga;
                $seenIds[$manga['id']] = true;
            }
        }
    
        $response = [
            'status' => empty($merged) ? 'error' : 'success',
            'data' => array_slice($merged, 0, 20), // Giới hạn hiển thị 20 kết quả
            'keyword' => $keyword
        ];
    
        echo json_encode($response);
    }


    
    public function report() {
        $manga = $this->mangaModel->getBySlug(S_GET('slug'));
        $exist = $this->reportModel->ListsFields('id', "type = ? AND slug = ? AND chapter = ? AND status = ?", [S_GET('reason'), S_GET('slug'), S_GET('chapter'), 'pending']);
        if(!empty($exist['data'])){
             echo json_encode([
                'success' => false,
                'message' => "Lỗi này đã được người khác báo cáo!!!",
            ]); 
            exit();
        } else {
            $this->reportModel->addPost('otakusic_report', [
                    'type' => S_GET('reason'),
                    'description' => S_GET('description'),
                    'name' => $manga['name'],
                    'slug' => S_GET('slug'),
                    'chapter' => S_GET('chapter'),
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s'),
                ]
            );
            
            echo json_encode([
                'success' => true,
                'message' => "Thông tin đã được gửi đến Otakusic",
            ]);  
        }
    }
    
    public function random() {
        $random = $this->mangaModel->ListsFields('slug', "status = ? AND (latest_chapter > ? OR latest_chapter != NULL)", ['active', 0], "RAND()", 1, 1);
        echo json_encode([
            'success' => true,
            'slug' => $random['data'][0]['slug'],
        ]); 
    }
    
    public function rating() {
        $data = json_decode(file_get_contents('php://input'), true);

        $rating = $data['rating'];
        $slug = $data['manga_slug'];
        
        $this->ratingModel->insert([
            'rating' => $rating,
            'manga_slug' => $slug,
        ]);
        
        $this->caching($slug);
        
        echo json_encode([
            'status' => 'success',
            'message' => "Đánh giá đã được gửi thành công",
        ]);  
    }
    
    public function chapter() {
        $slug               = $_GET['manga_slug'] ?? '';
        $manga              = $this->mangaModel->getBySlug($slug, 'status, name, created_role');
        $is_special_role    = ($manga['created_role'] == 'translator' || $manga['created_role'] == 'creator');
        $is_logged_in       = Session::get('user_id') ?? ($_COOKIE['otakusic_amme'] ?? '');
        
        $chapters = $this->chapterModel->ListsFields(
            'id, chapter_name, chapter_title, chapter_slug, updated_at, status, public_at, view',
            'manga_slug = ?',
            [$slug],
            'CAST(chapter_name AS DECIMAL(10,2)) DESC',
            1, 10000
        );
    
        $result = [];
        $count = count($chapters['data']);
        
        $readChapters = [];
        if ($is_logged_in) {
            $readChapters = $this->userReadChapterModel->ListsFields(
                "*", "user_id = ? AND manga_slug = ?",
                [$is_logged_in, $slug],
                'chapter_slug DESC',
                1,
                1000
            )['data'];
            $readChapters = array_column($readChapters, 'chapter_slug');
        }

    
        foreach ($chapters['data'] as $chapter) {
            $is_locked = false;
    
            // Danh sách rule khóa theo từng truyện (slug => số chương bắt đầu khóa)
            $specialMangaRules = [
                'the-fragrant-flower-blooms-with-dignity-kaoru-hana-wa-rin-to-saku' => 140,
                'ban-cung-lop' => 1,
                'jujutsu-kaiden-modulo' => 1,
            ];
            
            // Điều kiện khóa mặc định cho truyện đặc biệt
            if (empty($is_logged_in) && $is_special_role) {
                if (isset($specialMangaRules[$slug])) {
                    // Nếu slug có trong danh sách rule riêng
                    if (floatval($chapter['chapter_name']) >= $specialMangaRules[$slug]) {
                        $is_locked = true;
                    }
                } else {
                    // Điều kiện mặc định: khóa nếu tổng số chương còn lại > 5
                    if ($count > 5) {
                        $is_locked = true;
                    }
                }
            }

        
            $result[] = [
                'chapter_name'  => $chapter['chapter_name'],
                'chapter_title' => $chapter['chapter_title'],
                'chapter_slug'  => $chapter['chapter_slug'],
                'updated_at'    => $chapter['updated_at'],
                'status'        => $chapter['status'],
                'public_at'     => $chapter['public_at'],
                'is_locked'     => $is_locked,
                'is_read'       => in_array($chapter['chapter_slug'], $readChapters),
                'view'          => $chapter['view'],
            ];
    
            if($is_special_role) $count--;
        }
    
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'chapters' => $result]);
        exit;
    }
    
    public function banner() {
        $banner = $this->mangaModel->ListsFields('slug, thumb_url, name', 'status = ? AND featured = ?', ['active', 'yes'], 'RAND()', 1, 1);
        
        header('Content-Type: application/json');
        echo json_encode($banner['data'][0]);
    }
    
    public function caching($slug)
    {
        $cacheBasePath = ROOT_PATH . '/writeable/cache/otakusic.com';
    
        $folder = $cacheBasePath . '/chi-tiet' . '/' . $slug;
        if (is_dir($folder)) {
            $this->deleteFolder($folder);
        }
    }
    
    public function deleteFolder($folderPath) {
        // Bảo vệ không xóa folder gốc
        $protectedFolders = [
            realpath(ROOT_PATH . '/writeable/cache/otakusic.com'),
            realpath(ROOT_PATH . '/writeable/cache/otakusic.com/doc-truyen'),
            realpath(ROOT_PATH . '/writeable/cache/otakusic.com/chi-tiet'),
        ];
    
        if (in_array(realpath($folderPath), $protectedFolders)) {
            return false;
        }
    
        if (!is_dir($folderPath)) {
            return false;
        }
    
        $items = scandir($folderPath);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $folderPath . '/' . $item;
            if (is_dir($path)) {
                $this->deleteFolder($path);
            } else {
                unlink($path);
            }
        }
    
        return rmdir($folderPath);
    }


}