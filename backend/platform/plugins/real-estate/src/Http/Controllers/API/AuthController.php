<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Notifications\ConfirmEmailNotification;
use Botble\RealEstate\Services\ReferralService;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseController
{
    /**
     * Register a new account
     *
     * Mirrors the web Fronts\RegisterController, but returns a Sanctum bearer token instead of
     * starting a session. When email verification is enabled the account is created unconfirmed
     * and NO token is issued — the client must verify then log in, exactly like the web flow.
     *
     * @group Real Estate - Authentication
     */
    public function register(Request $request)
    {
        abort_unless(RealEstateHelper::isRegisterEnabled(), 404);

        $request->validate([
            'first_name' => ['required', 'string', 'max:120', 'min:2'],
            'last_name' => ['required', 'string', 'max:120', 'min:2'],
            'email' => ['required', 'string', 'email', 'max:60', 'min:6', 'unique:re_accounts'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            // A friend's invite code. Deliberately NOT validated against re_accounts: a mistyped
            // code must not block the sign-up the person is in the middle of. It is resolved
            // after the account exists, and silently ignored if it is not real.
            'referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        // Pass the RAW password: Account casts `password => hashed`, which hashes on set.
        // Calling Hash::make here as well would double-hash and lock the user out.
        // Privilege columns (is_featured, credits, confirmed_at, is_public_profile, blocked_at…)
        // are never taken from request input — set explicitly below, mirroring the web flow.
        $account = Account::query()->create([
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'username' => Account::generateUsername(
                $request->input('first_name'),
                $request->input('last_name')
            ),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'password' => $request->input('password'),
        ]);

        // Records the referral as PENDING when a valid code is supplied. Nothing is awarded until
        // this account's first package purchase completes — a code that pays at sign-up pays for
        // throwaway accounts. Never blocks registration on a bad code.
        app(ReferralService::class)->attach($account, $request->input('referral_code'));

        event(new Registered($account));

        EmailHandler::setModule(REAL_ESTATE_MODULE_SCREEN_NAME)
            ->setVariableValues([
                'account_name' => $account->name,
                'account_email' => $account->email,
            ])
            ->sendUsingTemplate('account-registered');

        // Verification required: leave the account unconfirmed, send the confirmation email and
        // stop here. Login is blocked until confirmed_at is set (see login() below), so issuing a
        // token now would be a token the client cannot use anyway.
        if (setting('verify_account_email', false)) {
            $account->notify(app(ConfirmEmailNotification::class));

            return $this
                ->httpResponse()
                ->setMessage(trans('plugins/real-estate::account.verification_email_sent'))
                ->toApiResponse();
        }

        $account->confirmed_at = Carbon::now();
        $account->is_public_profile = false;
        $account->save();

        $token = $account->createToken('auth-token')->plainTextToken;

        return $this
            ->httpResponse()
            ->setData([
                'account' => new AccountResource($account),
                'token' => $token,
                'token_type' => 'Bearer',
            ])
            ->setMessage(trans('plugins/real-estate::account.registered_success'))
            ->toApiResponse();
    }

    /**
     * Login
     *
     * @group Real Estate - Authentication
     */
    public function login(Request $request)
    {
        abort_unless(RealEstateHelper::isLoginEnabled(), 404);

        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = Account::query()->where('email', $request->input('email'))->first();

        // Generic message on both the missing-account and wrong-password paths so the endpoint
        // cannot be used to enumerate which emails have accounts.
        if (! $account || ! Hash::check($request->input('password'), $account->password)) {
            throw ValidationException::withMessages([
                'email' => [trans('plugins/real-estate::account.credentials_do_not_match')],
            ]);
        }

        if (setting('verify_account_email', false) && empty($account->confirmed_at)) {
            throw ValidationException::withMessages([
                'email' => [trans('plugins/real-estate::account.email_not_confirmed', [
                    'resend_link' => route('public.account.resend_confirmation', ['email' => $account->email]),
                ])],
            ]);
        }

        if ($account->blocked_at) {
            $message = trans('plugins/real-estate::account.blocked_account_message');

            if ($account->blocked_reason) {
                $message .= ' ' . trans('plugins/real-estate::account.blocked_reason_label', ['reason' => $account->blocked_reason]);
            }

            throw ValidationException::withMessages(['email' => [$message]]);
        }

        // One live token per login, matching the car-manager API: drop any previous tokens so a
        // lost/leaked device token cannot outlive a fresh sign-in.
        $account->tokens()->delete();

        $token = $account->createToken('auth-token')->plainTextToken;

        return $this
            ->httpResponse()
            ->setData([
                'account' => new AccountResource($account),
                'token' => $token,
                'token_type' => 'Bearer',
            ])
            ->setMessage(trans('plugins/real-estate::account.login_success'))
            ->toApiResponse();
    }

    /**
     * Logout
     *
     * @group Real Estate - Authentication
     * @authenticated
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::account.logout_success'))
            ->toApiResponse();
    }

    /**
     * Send password reset link
     *
     * @group Real Estate - Authentication
     */
    public function forgotPassword(Request $request)
    {
        abort_unless(RealEstateHelper::isLoginEnabled(), 404);

        $request->validate(['email' => ['required', 'email']]);

        $status = Password::broker('accounts')->sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return $this
                ->httpResponse()
                ->setMessage(trans($status))
                ->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setError()
            ->setMessage(trans($status))
            ->toApiResponse();
    }

    /**
     * Reset password
     *
     * @group Real Estate - Authentication
     */
    public function resetPassword(Request $request)
    {
        abort_unless(RealEstateHelper::isLoginEnabled(), 404);

        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // forceFill the RAW password — the `hashed` cast hashes it on save. The account's
        // existing tokens are dropped so a reset triggered from a "forgot password" flow also
        // kicks out whoever might currently be holding a token.
        $status = Password::broker('accounts')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Account $account, string $password): void {
                $account->forceFill(['password' => $password])->save();
                $account->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this
                ->httpResponse()
                ->setMessage(trans($status))
                ->toApiResponse();
        }

        return $this
            ->httpResponse()
            ->setError()
            ->setMessage(trans($status))
            ->toApiResponse();
    }
}
