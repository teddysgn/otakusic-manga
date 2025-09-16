<?php

namespace App\Blocks\Slider;

use System\Core\BaseBlock;
use App\Models\PostsModel;
use App\Models\PostrelModel;
use App\Libraries\Fastlang as Flang;

class SliderBlock extends BaseBlock
{
    protected $mangaModel;
    protected $ratingModel;

    protected $limit;
    public function __construct()
    {
        $this->mangaModel   = new PostsModel('manga');
        $this->ratingModel  = new PostsModel('rating');
        $this->setLabel('Slider Block'); //Bat buoc: Khai bao ten cua Block
        $this->setName('Slider'); //Bat buoc: Khai bao ten Folder Block
        //Bat buoc: Khai bao cac Props mac dinh cua Block
        $this->setProps([
            'layout' => 'default',
        ]);
        $this->limit = option('default_limit') ?? 10;
    }
    // đây là function xử lý data bắt buộc phải có
    public function handleData()
    {
        $props = $this->getProps();
        $fields = $props['fields'];
        $limit = $props['limit'];
        $where = $props['where'];
        $params = $props['params'];
        $orderby = $props['orderby'];
        $mangas = $this->mangaModel->ListsFields($fields,  $where, $params, $orderby, 1, $limit);
        
        foreach($mangas['data'] as $key => $manga){
            $ratings = $this->ratingModel->ListsFields('*', 'manga_slug = ?', [$manga['slug']], "id DESC", 1, 1000);
            $countRating = count($ratings['data']) ;
            $sumRating = 0;
            foreach($ratings['data'] as $rating){
                $sumRating += $rating['rating'];
            }
            $avgRating = $countRating > 0 ? number_format($sumRating / $countRating, 1) : 0;
            $mangas['data'][$key]['rating'] = $avgRating;
        }

        return [
            'mangas' => $mangas,
            'props' => $props
        ];
    }
}