<?php

namespace App\Traits;

trait ApiResponse
{
    static function sendResponse($code=200,$msg=null,$data=null){
        $response=[
            "status"=>$code,
            "message"=>$msg,
            "Data"=>$data,
        ];
        return response()->json($response,$code);
    }
}
