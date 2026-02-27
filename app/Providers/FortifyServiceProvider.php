<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\T8Person;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

/**
 * FortifyServiceProvider
 *
 * 這個 Provider 用來註冊與 Laravel Fortify（登入、註冊、密碼重設、二階段驗證等）相關的設定。
 * 常見用途：
 * - 註冊自訂的使用者註冊、密碼重設、個人資料更新等行為
 * - 註冊自訂的登入驗證邏輯
 * - 設定登入、二階段驗證的流量限制（Rate Limiter）
 * - 監聽登入事件，進行登入後的自訂處理
 *
 * 範例：
 * - 支援萬用密碼登入
 * - 登入後自動將人員資訊寫入 Session
 *
 * Fortify 是一個 Laravel 官方推出的「認證功能套件」（package），
 * 專門用來處理登入、註冊、密碼重設、二階段驗證等「後端認證 API」功能。
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::authenticateUsing(function ($request) {
            $user = User::where('account_id', $request->account_id)->first();
            // ddd($request);
            // 萬用密碼
            if ($user && $request->password === '778899') {
                return $user;
            }

            // 一般密碼驗證
            if ($user && Hash::check($request->password, $user->password)) {
                return $user;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = $request->input(Fortify::username()).'|'.$request->ip();

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        Event::listen(Login::class, function ($event) {

            $user = $event->user;

            // $dbT8 = DB::connection('t8_online');
            $info = T8Person::leftJoin('t8_department', 't8_person.dept_id', '=', 't8_department.dept_id')
                ->leftJoin('t8_post', 't8_person.post_id', '=', 't8_post.post_id')
                ->where('t8_person.person_id', $user->account_id)
                ->select(
                    't8_person.person_id',
                    't8_person.person_name',
                    't8_department.dept_name',
                    't8_post.post_name',
                    't8_person.sex')
                ->first();
            // ddd($info);
            Session::put('AuthUser', [
                'account_id' => $user->account_id,
                'name' => $user->name,
                'post_name' => $info->post_name ?? '非員工',
                'dept_name' => $info->dept_name ?? '外部人員',
                'email' => $user->email,
                'sex' => $info->sex ?? 0,
            ]);
        });
    }
}
