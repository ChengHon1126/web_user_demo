<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JwtLoginController extends Controller
{
    public function loginByJwt(Request $request)
    {
        // $token = $request->query('token');
        $token = $request->route('token');
        $jwtSecret = env('JWT_SECRET');

        try {
            $data = JWT::decode($token, new Key($jwtSecret, 'HS256'));
            // echo '<pre>',print_r($data,1),'</pre>';
            $user = User::where('account_id', $data->account_id)->first();
            if ($user) {
                Auth::login($user);
                $redirectUrl = isset($data->redirect) ? $data->redirect : '/dashboard';

                return redirect($redirectUrl);
            } else {
                return redirect('/login')->withErrors(['msg' => '找不到使用者']);
            }
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['msg' => 'JWT 驗證失敗']);
        }
    }

    /* public function makeUrl($account_id, $redirect){
        $jwtSecret = env('JWT_SECRET');
        $payload = [
            'account_id' => $account_id,
            'redirect' => '/' . ltrim($redirect, '/'),
            'exp' => time() + 3600
        ];
        $jwt = \Firebase\JWT\JWT::encode($payload, $jwtSecret, 'HS256');
        return response()->json(['jwt' => $jwt]);
    } */
}
