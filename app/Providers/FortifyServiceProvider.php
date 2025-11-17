<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Illuminate\Validation\ValidationException;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        $maxLoginAttempts = 5;

        Fortify::authenticateUsing(function (Request $request) use ($maxLoginAttempts) {
            $username = Fortify::username();
            $user = User::where($username, $request->input($username))->first();

            if (! $user) {
                return null;
            }

            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    $username => __('auth.inactive'),
                ]);
            }

            if (! Hash::check($request->password, $user->password)) {
                $newAttempts = min($maxLoginAttempts, $user->failed_login_attempts + 1);

                $user->forceFill([
                    'failed_login_attempts' => $newAttempts,
                    'is_active' => $newAttempts >= $maxLoginAttempts ? false : $user->is_active,
                ])->save();

                if ($newAttempts >= $maxLoginAttempts) {
                    throw ValidationException::withMessages([
                        $username => __('auth.inactive'),
                    ]);
                }

                $remaining = $maxLoginAttempts - $newAttempts;

                throw ValidationException::withMessages([
                    $username => trans_choice('auth.remaining_attempts', $remaining, ['count' => $remaining]),
                ]);
            }

            if ($user->failed_login_attempts > 0) {
                $user->forceFill(['failed_login_attempts' => 0])->save();
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
