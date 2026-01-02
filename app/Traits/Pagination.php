<?php

namespace App\Traits;

trait Pagination
{
    static function paginationResources($collection,$resourceName){
        if(count($collection)>0):
            if($collection->total()>= $collection->perPage()){
                $records = $resourceName::collection($collection);
                $data=[
                    "records"=>$records,
                    "pagination links"=>[
                        "current page"=>$collection->currentPage(),
                        "per page"=>$collection->perPage(),
                        "total"=>$collection->total(),
                        "links"=>[
                            "first"=>$collection->url(1),
                            "next"=>$collection->nextPageUrl(),
                            "previous" => $collection->previousPageUrl(),
                            "last"=>$collection->url($collection->lastPage())
                        ]
                    ]
                ];
                return $data;
            }
        return $resourceName::collection($collection);
        endif;
        return [];
    }
}
