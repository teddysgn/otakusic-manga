<?php

namespace App\Controllers\Backend;

use System\Core\BaseController;
use System\Libraries\Render;
use System\Libraries\Session;
use App\Models\PostsModel;
use App\Models\TermsModel;
use App\Models\UsersModel;

class ChapterController extends BaseController
{
    protected $slug;
    protected $limit;
    protected $chapterModel;
    protected $mangaModel;
    protected $name;
    protected $folder_view;
    protected $folder_uploads;
    protected $admin_user;

    public function __construct()
    {
        load_helpers(['backend']);
        $this->limit            = 50;
        $this->chapterModel     = new PostsModel('chapters');
        $this->mangaModel       = new PostsModel('manga');
        $this->userModel        = new UsersModel;
        $this->folder_uploads   = 'public/uploads/chapter/';
        
        $totalMangas    = $this->mangaModel->countPosts('otakusic_manga');
        
        $chapterToday   = $this->chapterModel->ListsFields('id',  'DATE(created_at) = CURDATE() ', [], '', 1, 1000);
        $updatedToday   = count($chapterToday['data']);
        
        $chapterWeek    = $this->chapterModel->ListsFields('id',  'YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) ', [], '', 1, 2000);
        $updatedWeek    = count($chapterWeek['data']);
        
        $chapterMonth   = $this->chapterModel->ListsFields('id',  'YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) ', [], '', 1, 3000);
        $updatedMonth   = count($chapterMonth['data']);
        
        $this->data('updatedToday', $updatedToday);
        $this->data('updatedWeek', $updatedWeek);
        $this->data('updatedMonth', $updatedMonth);
        $this->data('totalMangas', $totalMangas);
    }

    public function index($id)
    {
        $this->slug = manga_form($id);
        $fields = '*';
        $limit = $this->limit;
        $where = 'manga_id LIKE ?';
        $params = array($id);
        $order = 'CAST(chapter_name AS DECIMAL(10,2)) DESC';
        
        if(S_GET('sort') != null){
            switch(S_GET('sort')){
                case 'chapter_name ASC':
                    $order = 'CAST(chapter_name AS DECIMAL(10,2)) ASC';
                    break;
                case 'chapter_name DESC':
                    $order = 'CAST(chapter_name AS DECIMAL(10,2)) DESC';
                    break;
                case 'updated_at DESC':
                    $order = 'updated_at DESC';
                    break;
                default:
                    $order= $_GET['sort'];
                    break;
            }
        }
    

        if(S_GET('q') != null){
            $where .= " AND ((chapter_title LIKE ? OR chapter_name LIKE ?))";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        // Danh sách Manga
        $chapters = $this->chapterModel->ListsFields($fields,  $where, $params, $order, 1, $limit);
        $total = $this->chapterModel->ListsFields($fields,  $where, $params, $order, 1, 10000);
        $totalChapters = count($total['data']);

        $manga = $this->mangaModel->getById($id);
        
        $this->data('chapters', $chapters);
        $this->data('user', $user);
        $this->data('totalChapters', $totalChapters);
        $this->data('manga', $manga);
        $this->data('paged', 1);
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách Chapter | Otakusic');
        
       
        
        if(S_GET('type') == null){
            echo $result = Render::html('Backend/chapter_index', $this->data);
        } else if(S_GET('type') == 'api'){
            echo $result = Render::html('Backend/chapter_admin', $this->data);
        }
    }
    
    public function paged($id, $paged = 1)
    {
        $this->slug = manga_form($id );
        $fields = '*';
        $limit = $this->limit;
        
        $where = 'manga_id LIKE ?';
        $params = array($id);
        $order = 'CAST(chapter_name AS DECIMAL(10,2)) DESC';
        
        if(S_GET('sort') != null){
            switch(S_GET('sort')){
                case 'chapter_name ASC':
                    $order = 'CAST(chapter_name AS DECIMAL(10,2)) ASC';
                    break;
                case 'chapter_name DESC':
                    $order = 'CAST(chapter_name AS DECIMAL(10,2)) DESC';
                    break;
                case 'updated_at DESC':
                    $order = 'updated_at DESC';
                    break;
                default:
                    $order= $_GET['sort'];
                    break;
            }
            
        }

        if(S_GET('q') != null){
            $where .= " AND ((chapter_title LIKE ? OR chapter_name LIKE ?))";
            $params[] = "%" .S_GET('q') . "%";
            $params[] = "%" .S_GET('q') . "%";
        }
        
        // Danh sách Manga
        $chapters = $this->chapterModel->ListsFields($fields,  $where, $params, $order, $paged, $limit);
        $total = $this->chapterModel->ListsFields($fields,  $where, $params, $order, 1, 10000);
        $totalChapters = count($total['data']);

        $manga = $this->mangaModel->getById($id);
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        $this->data('chapters', $chapters);
        $this->data('user', $user);
        $this->data('totalChapters', $totalChapters);
        $this->data('manga', $manga);
        $this->data('paged', $paged);
        $this->data('slug', $this->slug);
        $this->data('sort', S_GET('sort') ?? '');
        $this->data('keysearch', S_GET('q') ?? '');
        $this->data('title', 'Admin | Danh sách Chapter | Otakusic');
        
        if($manga['type'] == 'self'){
            $result = Render::html('Backend/chapter_index', $this->data);
        } else if($manga['type'] == 'crawl') {
            $result = Render::html('Backend/chapter_admin', $this->data);
        }
        
        echo $result;
    }

    public function get($id)
    {
        header('Content-Type: application/json; charset=utf-8');
        $chapter = $this->chapterModel->getById($id);

        $chapter['public_at'] = date("d/m/Y H:i", strtotime($chapter['public_at']));
        

        echo json_encode($chapter);
    }

    public function edit($id)
    {
        $errors = [];
    
        $newName = S_POST('chapter_name');
        $newSlug = create_slug($newName);
        $data = [
            'chapter_name'  => $newName,
            'chapter_title' => S_POST('chapter_title'),
            'chapter_slug'  => $newSlug,
            'manga_slug'    => S_POST('manga_slug'),
            'manga_id'      => S_POST('manga_id'),
            'view'          => S_POST('view') ?? 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
        
        $user_id = Session::get('user_id') ?? @$_COOKIE['otakusic_amme'];
        $user = $this->userModel->getUserById($user_id);
        
        if (!empty(S_POST('public_at')) || !isset($_POST['public_at'])) {
            $publicAt = \DateTime::createFromFormat('d/m/Y H:i', S_POST('public_at'));
            $now = new \DateTime();
        
            $data['public_at'] = $publicAt->format('Y-m-d H:i:s');
        
            // So sánh với thời gian hiện tại
            if ($publicAt > $now) {
                $data['status'] = 'inactive';
            } else {
                $data['status'] = 'active';
            }
        } else {
            $data['public_at'] = date('Y-m-d H:i:s');
            $data['status'] = 'active';
        }

    
        if ($data['chapter_name'] === '') {
            $errors[] = '<strong>Tên Chapter</strong> không được để trống.';
        }
    
        $exists = $this->chapterModel->ListsFields('*', 'manga_slug = ? AND chapter_slug = ? AND id != ?', [$data['manga_slug'], $newSlug, $id], '', 1, 1);
        if (!empty($exists['data'])) {
            $errors[] = '<strong>Chapter</strong> đã tồn tại!';
        }
    
        if (!empty($errors)) {
            Session::flash('error', $errors);
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }
    
        $chapter = $this->chapterModel->getById($id);
        $manga   = $this->mangaModel->getBySlug($data['manga_slug']);
    
        $oldSlug = $chapter['chapter_slug'];
        $data['chapter_slug'] = ($oldSlug !== $newSlug) ? $newSlug : $oldSlug;
    
        $baseDir = $this->folder_uploads . $data['manga_slug'] . '/';
        $oldDir  = $baseDir . $oldSlug . '/';
        $newDir  = $baseDir . $data['chapter_slug'] . '/';
    
        if (!is_dir($baseDir)) {
            mkdir($baseDir, 0777, true);
        }
        if ($data['chapter_slug'] !== $oldSlug) {
            if (is_dir($oldDir)) {
                rename($oldDir, $newDir);
            } else {
                mkdir($newDir, 0777, true);
            }
        }
    
        // Xử lý xóa ảnh
        $keep   = S_POST('existing_images') ?: [];
        $delete = S_POST('delete_images') ?: [];
        foreach ($delete as $fname) {
            $path = $newDir . $fname;
            if (file_exists($path) && is_file($path)) {
                @unlink($path);
            }
        }
    
        // Xử lý upload ảnh mới + watermark
        $saved = [];
        if (!empty($_FILES['pictures']['name'][0])) {
            $total = count($_FILES['pictures']['name']);
            for ($i = 0; $i < $total; $i++) {
                $error   = $_FILES['pictures']['error'][$i];
                $tmpName = $_FILES['pictures']['tmp_name'][$i];
                $orig    = $_FILES['pictures']['name'][$i];
                if ($error !== UPLOAD_ERR_OK || !$orig) continue;
    
                $newFileName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                while (file_exists($newDir . $newFileName)) {
                    $newFileName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                }
                $dest = $newDir . $newFileName;
    
                $info = @getimagesize($tmpName);
                if ($info === false) continue;
                $mime = $info['mime'];
    
                switch ($mime) {
                    case 'image/jpeg':
                        $img = @imagecreatefromjpeg($tmpName);
                        break;
                    case 'image/png':
                        $img = @imagecreatefrompng($tmpName);
                        imagepalettetotruecolor($img);
                        imagealphablending($img, true);
                        imagesavealpha($img, true);
                        break;
                    case 'image/gif':
                        $img = @imagecreatefromgif($tmpName);
                        break;
                    case 'image/webp':
                        $img = @imagecreatefromwebp($tmpName);
                        break;
                    default:
                        continue 2;
                }
                if (!$img) continue;
    
                // === WATERMARK ===
                $logoPath = $_SERVER['DOCUMENT_ROOT'] . '/public/uploads/logo/logo.png';
                if (file_exists($logoPath)) {
                    $logo = imagecreatefrompng($logoPath);
                    imagepalettetotruecolor($logo);
                    imagealphablending($logo, true);
                    imagesavealpha($logo, true);
    
                    $logoW = imagesx($logo);
                    $logoH = imagesy($logo);
                    $imgW  = imagesx($img);
                    $imgH  = imagesy($img);
    
                    $scale = 0.15;
                    $newLogoW = (int)($imgW * $scale);
                    $newLogoH = (int)($logoH * ($newLogoW / $logoW));
    
                    $resizedLogo = imagecreatetruecolor($newLogoW, $newLogoH);
                    imagealphablending($resizedLogo, false);
                    imagesavealpha($resizedLogo, true);
                    imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoW, $newLogoH, $logoW, $logoH);
    
                    // Gắn logo lên góc trên trái (10,10)
                    $x = $imgW - $newLogoW - 10; // vị trí ngang: chiều rộng ảnh - chiều rộng logo - khoảng cách
                    $y = 10;                     // vị trí dọc: 10px từ mép trên
                    
                    $this->imagecopymerge_alpha($img, $resizedLogo, $x, $y, 0, 0, $newLogoW, $newLogoH, 55);
    
                    imagedestroy($logo);
                    imagedestroy($resizedLogo);
                }
    
                imagewebp($img, $dest, 80);
                imagedestroy($img);
    
                $saved[] = $newFileName;
            }
        }
    
        $final = array_values(array_merge($keep, $saved));
        $data['api_url'] = json_encode($final);
    
        $this->chapterModel->editPost('otakusic_chapters', $id, $data);
        $this->mangaModel->editPost('otakusic_manga', $manga['id'], ['updated_at' => date('Y-m-d H:i:s'), 'updated_role' => $user['role'], 'updated_by' => $user['id']]);
    
        Session::flash('success', 'Cập nhật chapter thành công!');
        redirect($_SERVER['HTTP_REFERER']); // hoặc redirect('/admin/chapters')
    }

    
    public function add()
    {
        $errors = [];
        $data = [
            'chapter_name'      => S_POST('chapter_name'),
            'chapter_title'     => S_POST('chapter_title'),
            'chapter_slug'      => create_slug(S_POST('chapter_name')),
            'manga_slug'        => S_POST('manga_slug'),
            'manga_id'          => S_POST('manga_id'),
            'view'              => S_POST('view') ?? 0,
            'updated_at'        => date('Y-m-d H:i:s'),
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        
        if(S_POST('public_at') != null){
            $data['public_at'] = \DateTime::createFromFormat('d/m/Y H:i', S_POST('public_at'))->format('Y-m-d H:i:s');
            $data['status'] = 'inactive';
        } else {
            $data['public_at'] = date('Y-m-d H:i:s');
            $data['status'] = 'active';
        }
    
        if ($data['chapter_name'] === '') {
            $errors[] = '<strong>Tên Chapter</strong> không được để trống.<br>';
        }
        
        if (count($_FILES['pictures']['name']) <= 1) {
            $errors[] = '<strong>Hình ảnh</strong> không được để trống.<br>';
        }
        
    
        $fields = '*';
        $where = 'manga_slug = ? AND chapter_slug = ?';
        $params = [$data['manga_slug'], $data['chapter_slug']];
        $checkName = $this->chapterModel->ListsFields($fields, $where, $params, '', 1, 10);
    
        if (!empty($checkName['data'])) {
            $errors[] = '<strong>Chapter</strong> truyện đã tồn tại!.<br>';
        }
    
        if (!empty($errors)) {
            Session::flash('error', implode(' ', $errors));
            redirect($_SERVER['HTTP_REFERER']); // hoặc redirect('/admin/chapters')
            exit;
        }
    
        $manga = $this->mangaModel->getBySlug($data['manga_slug']);
    
        // Thư mục upload
        $uploadBase = $this->folder_uploads . $data['manga_slug'] . '/' . $data['chapter_slug'] . '/';
        if (!is_dir($uploadBase)) {
            mkdir($uploadBase, 0777, true);
        }
    
        $savedFiles = [];
        $total = count($_FILES['pictures']['name']);
        $logoPath = $_SERVER['DOCUMENT_ROOT'] . '/public/uploads/logo/logo.png';
    
        for ($i = 0; $i < $total; $i++) {
            $error    = $_FILES['pictures']['error'][$i];
            $tmpName  = $_FILES['pictures']['tmp_name'][$i];
            $origName = $_FILES['pictures']['name'][$i];
            if ($error !== UPLOAD_ERR_OK || !$origName) continue;
    
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    
            if ($ext == 'zip') {
                // Xử lý file zip
                $extractPath = sys_get_temp_dir() . '/zip_' . uniqid();
                mkdir($extractPath, 0777, true);
    
                $zip = new \ZipArchive();
                if ($zip->open($tmpName) === TRUE) {
                    $zip->extractTo($extractPath);
                    $zip->close();
    
                    $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($extractPath));
                    foreach ($rii as $file) {
                        if ($file->isDir()) continue;
                        $filePath = $file->getPathname();
                        $fileExt = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
                        if (!in_array($fileExt, ['jpg','jpeg','png','gif','webp'])) continue;
    
                        $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                        while (file_exists($uploadBase . $newName)) {
                            $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                        }
                        $dest = $uploadBase . $newName;
    
                        $info = @getimagesize($filePath);
                        if ($info === false) continue;
                        $mime = $info['mime'];
    
                        switch ($mime) {
                            case 'image/jpeg': $img = @imagecreatefromjpeg($filePath); break;
                            case 'image/png':
                                $img = @imagecreatefrompng($filePath);
                                imagepalettetotruecolor($img);
                                imagealphablending($img, true);
                                imagesavealpha($img, true);
                                break;
                            case 'image/gif': $img = @imagecreatefromgif($filePath); break;
                            case 'image/webp':
                                copy($filePath, $dest);
                                if (file_exists($logoPath)) {
                                    $image = imagecreatefromwebp($dest);
                                    $logo = imagecreatefrompng($logoPath);
                                    $imageWidth = imagesx($image);
                                    $logoWidth = imagesx($logo);
                                    $logoHeight = imagesy($logo);
                                    $newLogoWidth = intval($imageWidth * 0.2);
                                    $newLogoHeight = intval(($newLogoWidth / $logoWidth) * $logoHeight);
                                    $resizedLogo = imagecreatetruecolor($newLogoWidth, $newLogoHeight);
                                    imagealphablending($resizedLogo, false);
                                    imagesavealpha($resizedLogo, true);
                                    imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoWidth, $newLogoHeight, $logoWidth, $logoHeight);
                                    $x = $imageWidth - $newLogoWidth - 10; // cách mép phải 10px
                                    $y = 10;                               // cách mép trên 10px
                                    
                                    $this->imagecopymerge_alpha($img, $resizedLogo, $x, $y, 0, 0, $newLogoWidth, $newLogoHeight, 55); // 50% opacity
                                    imagewebp($image, $dest, 90);
                                    imagedestroy($image);
                                    imagedestroy($logo);
                                    imagedestroy($resizedLogo);
                                }
                                $savedFiles[] = $newName;
                                continue 2;
                            default:
                                continue 2;
                        }
    
                        if (!$img) continue;
    
                        if (file_exists($logoPath)) {
                            $logo = imagecreatefrompng($logoPath);
                            $imageWidth = imagesx($img);
                            $logoWidth = imagesx($logo);
                            $logoHeight = imagesy($logo);
                            $newLogoWidth = intval($imageWidth * 0.2);
                            $newLogoHeight = intval(($newLogoWidth / $logoWidth) * $logoHeight);
                            $resizedLogo = imagecreatetruecolor($newLogoWidth, $newLogoHeight);
                            imagealphablending($resizedLogo, false);
                            imagesavealpha($resizedLogo, true);
                            imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoWidth, $newLogoHeight, $logoWidth, $logoHeight);
                            imagecopy($img, $resizedLogo, 10, 10, 0, 0, $newLogoWidth, $newLogoHeight);
                            imagedestroy($logo);
                            imagedestroy($resizedLogo);
                        }
    
                        imagewebp($img, $dest, 80);
                        imagedestroy($img);
    
                        $savedFiles[] = $newName;
                    }
                    $this->deleteDir($extractPath);
                }
            } else {
                // xử lý file ảnh
                $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                while (file_exists($uploadBase . $newName)) {
                    $newName = substr(bin2hex(random_bytes(10)), 0, 10) . '.webp';
                }
                $dest = $uploadBase . $newName;
    
                $info = @getimagesize($tmpName);
                if ($info === false) continue;
                $mime = $info['mime'];
    
                switch ($mime) {
                    case 'image/jpeg': $img = @imagecreatefromjpeg($tmpName); break;
                    case 'image/png':
                        $img = @imagecreatefrompng($tmpName);
                        imagepalettetotruecolor($img);
                        imagealphablending($img, true);
                        imagesavealpha($img, true);
                        break;
                    case 'image/gif': $img = @imagecreatefromgif($tmpName); break;
                    case 'image/webp':
                        move_uploaded_file($tmpName, $dest);
                        if (file_exists($logoPath)) {
                            $image = imagecreatefromwebp($dest);
                            $logo = imagecreatefrompng($logoPath);
                            $imageWidth = imagesx($image);
                            $logoWidth = imagesx($logo);
                            $logoHeight = imagesy($logo);
                            $newLogoWidth = intval($imageWidth * 0.2);
                            $newLogoHeight = intval(($newLogoWidth / $logoWidth) * $logoHeight);
                            $resizedLogo = imagecreatetruecolor($newLogoWidth, $newLogoHeight);
                            imagealphablending($resizedLogo, false);
                            imagesavealpha($resizedLogo, true);
                            imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoWidth, $newLogoHeight, $logoWidth, $logoHeight);
                            imagecopy($image, $resizedLogo, 10, 10, 0, 0, $newLogoWidth, $newLogoHeight);
                            imagewebp($image, $dest, 90);
                            imagedestroy($image);
                            imagedestroy($logo);
                            imagedestroy($resizedLogo);
                        }
                        $savedFiles[] = $newName;
                        continue 2;
                    default:
                        continue 2;
                }
    
                if (!$img) continue;
    
                if (file_exists($logoPath)) {
                    $logo = imagecreatefrompng($logoPath);
                    $imageWidth = imagesx($img);
                    $logoWidth = imagesx($logo);
                    $logoHeight = imagesy($logo);
                    $newLogoWidth = intval($imageWidth * 0.2);
                    $newLogoHeight = intval(($newLogoWidth / $logoWidth) * $logoHeight);
                    $resizedLogo = imagecreatetruecolor($newLogoWidth, $newLogoHeight);
                    imagealphablending($resizedLogo, false);
                    imagesavealpha($resizedLogo, true);
                    imagecopyresampled($resizedLogo, $logo, 0, 0, 0, 0, $newLogoWidth, $newLogoHeight, $logoWidth, $logoHeight);
                    $x = $imageWidth - $newLogoWidth - 10; // cách mép phải 10px
                    $y = 10;                               // cách mép trên 10px
                    
                    $this->imagecopymerge_alpha($img, $resizedLogo, $x, $y, 0, 0, $newLogoWidth, $newLogoHeight, 55); // 50% opacity


                    imagedestroy($logo);
                    imagedestroy($resizedLogo);
                }
    
                imagewebp($img, $dest, 80);
                imagedestroy($img);
    
                $savedFiles[] = $newName;
            }
        }
    
        $data['api_url'] = json_encode($savedFiles);
        $this->chapterModel->addPost('otakusic_chapters', $data);
    
        if ((int)$manga['latest_chapter'] <= (int)$data['chapter_name']) {
            $this->mangaModel->editPost('otakusic_manga', $manga['id'], [
                'latest_chapter'    => $data['chapter_name'],
            ]);
        }
        
        $this->mangaModel->editPost('otakusic_manga', $manga['id'], [
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
    
        Session::flash('success', 'Thêm chapter thành công!');
        redirect($_SERVER['HTTP_REFERER']); // hoặc redirect('/admin/chapters')
    }
    
    private function imagecopymerge_alpha($dst_im, $src_im, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h, $pct) {
        $opacity = $pct / 100;
        // Duyệt từng pixel của watermark
        for ($x = 0; $x < $src_w; $x++) {
            for ($y = 0; $y < $src_h; $y++) {
                $rgba = imagecolorat($src_im, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;
                $alpha = (int)round(127 - (127 - $alpha) * $opacity); // ✅ fix lỗi float->int
                $color = imagecolorsforindex($src_im, imagecolorat($src_im, $x, $y));
                $newColor = imagecolorallocatealpha($dst_im, $color['red'], $color['green'], $color['blue'], $alpha);
                imagesetpixel($dst_im, $dst_x + $x, $dst_y + $y, $newColor);
            }
        }
    }




    private function deleteDir($dirPath) {
        if (!is_dir($dirPath)) return;
        $objects = scandir($dirPath);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                $filePath = $dirPath . "/" . $object;
                if (is_dir($filePath))
                    $this->deleteDir($filePath);
                else
                    unlink($filePath);
            }
        }
        rmdir($dirPath);
    }


    
    public function edit_api($id)
    {
        // 1. Header JSON
        header('Content-Type: application/json; charset=utf-8');
        
        // 2. Response & error
        $response = ['success' => false, 'message' => ''];
        $errors = [];

        // 3. Lấy dữ liệu POST
        $newName        = S_POST('chapter_name');
        $newSlug = create_slug($newName);
        $data = [
            'chapter_name'  => $newName,
            'chapter_title' => S_POST('chapter_title'),
            'chapter_slug'  => create_slug(S_POST('chapter_name')),
            'manga_slug'    => S_POST('manga_slug'),
            'manga_id'      => S_POST('manga_id'),
            'api_url'       => S_POST('api_url'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($data['chapter_name'] === '')       $errors[] = '<strong>Tên Chapter</strong> không được để trống. <br>';

        $fields = '*';
        $where  = 'manga_slug = ? AND chapter_slug = ? AND id != ?';
        $params = [$data['manga_slug'], $newSlug, $id];
        $exists = $this->chapterModel->ListsFields($fields, $where, $params, '', 1, 1);
        if (!empty($exists['data'])) {
            http_response_code(422);
            echo json_encode(['success'=>false, 'message'=>'<strong>Chapter</strong> đã tồn tại! <br>']);
            exit;
        }

        if (!empty($errors)) {
            http_response_code(422);
            $response['message'] = implode(' ', $errors);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'success' => true,
                'message' => 'Thêm thành công!!!',
            ];
        }

        $chapter = $this->chapterModel->getById($id);
        $manga = $this->mangaModel->getBySlug($data['manga_slug']);

        // 9. Cập nhật database
        $this->chapterModel->editPost('otakusic_chapters', $id, $data);
        $this->mangaModel->editPost('otakusic_manga', $manga['id'], ['updated_at' => $data['updated_at']]);

        // 10. Trả response
        echo json_encode(['success'=>true, 'message'=>'Cập nhật thành công!']);
    }
    
    public function add_api()
    {
        // 1. Header JSON
        header('Content-Type: application/json; charset=utf-8');
        
        // 2. Khởi tạo response mặc định
        $response = [
            'success' => false,
            'message' => '',
        ];
        $errors = [];

        $data = [
            'chapter_name'      => S_POST('chapter_name'),
            'chapter_title'     => S_POST('chapter_title'),
            'chapter_slug'      => create_slug(S_POST('chapter_name')),
            'manga_slug'        => S_POST('manga_slug'),
            'manga_id'          => S_POST('manga_id'),
            'api_url'           => S_POST('api_url'),
            'updated_at'        => date('Y-m-d H:i:s'),
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        if ($data['chapter_name'] === '')       $errors[] = '<strong>Tên Chapter</strong> không được để trống. <br>';

        $fields = '*';
        $where = 'manga_slug = ? AND chapter_slug = ?';
        $params = array($data['manga_slug'], $data['chapter_slug']);
        
        $checkName = $this->chapterModel->ListsFields($fields,  $where, $params, '', 1, 10);
        if(!empty($checkName['data'])) {
            $errors[] = '<strong>Chapter</strong> truyện đã tồn tại!. <br>';
        }
        if (!empty($errors)) {
            http_response_code(422);
            $response['message'] = implode(' ', $errors);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'success' => true,
                'message' => 'Thêm thành công!!!',
            ];
        }

        $manga = $this->mangaModel->getBySlug($data['manga_slug']);
        
        $this->chapterModel->addPost('otakusic_chapters', $data);
        if((int)$manga['latest_chapter'] <= (int)$data['chapter_name'])
        $this->mangaModel->editPost('otakusic_manga', $manga['id'], ['updated_at' => $data['created_at'], 'latest_chapter' => $data['chapter_name']]);
        echo json_encode($response);
    }

    public function delete($id)
    {
        $item = $this->chapterModel->getById($id);

        if(empty($item)){
            
            $response = [
                'success' => false,
                'message' => 'Không thể xóa chapter',
            ];
            echo json_encode($response);
            exit;
        } else {
            $dir = $this->folder_uploads . $item['manga_slug'] . '/' . $item['chapter_slug'];
            $this->chapterModel->deletePost('otakusic_chapters', $id);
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
    
    public function status($data)
    {
        header('Content-Type: application/json');
        $data = explode('-', $data);
        $id = $data[1];
        $status = $data[0];
        $current_status = $status == 'active' ? 'inactive' : 'active';
        $this->chapterModel->editPost('otakusic_chapters', $id, ['status' => $current_status]);
        
        
        $response = [
            'success' => true,
            'status'  => $current_status,
        ];
        
        // Xuất JSON
        echo json_encode($response);
    }
}
