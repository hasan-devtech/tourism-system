<?php

namespace App\Traits;

use App\Models\Hotel;

trait UrlName
{
    static function urlNmae($url_title){
        $rows = Hotel::where(["url_name"=>$url_title])->count();
        if($rows > 0)
        return $url_title."-".($rows + 1);
        return $url_title;
    }
}
