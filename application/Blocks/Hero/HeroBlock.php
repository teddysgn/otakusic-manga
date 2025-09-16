<?php

namespace App\Blocks\Hero;

use System\Core\BaseBlock;
use App\Models\PostsModel;

class HeroBlock extends BaseBlock
{
    protected $mangaModel;
    protected $chapterModel;
    public function __construct()
    {
        $this->setLabel('Hero Block'); //Bat buoc: Khai bao ten cua Block
        $this->setName('Hero'); //Bat buoc: Khai bao ten Folder Block
        $this->mangaModel = new PostsModel('manga');
        $this->chapterModel = new PostsModel('chapters');
        //Bat buoc: Khai bao cac Props mac dinh cua Block
        $this->setProps([
            'layout' => 'default',
        ]);
    }
    // đây là function xử lý data bắt buộc phải có
    public function handleData()
    {
        $props      = $this->getProps();
        return [
            'props' => $props
        ];
    }
}