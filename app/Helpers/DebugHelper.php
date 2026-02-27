<?php

if (!function_exists('ddd')) {
    function ddd($data, $toArray = true, $exit = true)
    {
        if ($toArray && is_object($data)) {
            if (method_exists($data, 'toArray')) {
                $data = $data->toArray();
            } elseif ($data instanceof \JsonSerializable) {
                $data = $data->jsonSerialize();
            }
        }

        echo '<pre style="background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; font-size: 12px; line-height: 1.4;">'
            . print_r($data, true)
            . '</pre>';
        if ($exit) {
            die;
        }
    }
}

if (!function_exists('json_echo')) {
    function json_echo($data)
    {
        return response()->json(json_decode($data, true));
    }
}

if (!function_exists('error_response')) {
    function error_response($e)
    {
        return response()->json([
            'success' => false,
            'message' => '存取失敗：' . $e->getMessage()
        ], 500);
    }
}


