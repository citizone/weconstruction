<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Media\Facades\RvMedia;
use Botble\Media\Models\MediaFile;
use Botble\RealEstate\Http\Resources\AccountResource;
use Botble\RealEstate\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Authenticated self-service for the logged-in account.
 *
 * Kept separate from AccountController — which serves the PUBLIC agent directory
 * (index/show/getProperties) — so the public controller is not overloaded with write/delete
 * actions and the auth boundary stays obvious.
 *
 * The web equivalent lives in Fronts\PublicAccountController (postSettings / postSecurity /
 * postAvatar); these mirror it, but authorise via the Sanctum bearer token rather than the
 * `account` session guard.
 */
class ProfileController extends BaseController
{
    /**
     * Update profile
     *
     * Email and password are deliberately NOT editable here (email matches the web settings
     * form, which excludes it; password has its own endpoint). Only self-owned profile fields
     * are whitelisted — privilege columns (is_featured, is_verified, is_public_profile,
     * blocked_at, credits) are never accepted from input.
     *
     * @group Real Estate - Profile
     * @authenticated
     */
    public function update(Request $request)
    {
        $account = $request->user();

        $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:120', 'min:2'],
            'last_name' => ['sometimes', 'required', 'string', 'max:120', 'min:2'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'company' => ['sometimes', 'nullable', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:60'],
            'dob' => ['sometimes', 'nullable', 'date'],
            'hide_phone' => ['sometimes', 'boolean'],
            'hide_email' => ['sometimes', 'boolean'],
        ]);

        $account->update($request->only([
            'first_name',
            'last_name',
            'phone',
            'whatsapp',
            'company',
            'description',
            'gender',
            'dob',
            'hide_phone',
            'hide_email',
        ]));

        return $this
            ->httpResponse()
            ->setData(new AccountResource($account->refresh()))
            ->setMessage(trans('plugins/real-estate::account.profile_updated_success'))
            ->toApiResponse();
    }

    /**
     * Change password
     *
     * `current_password:account` (the web rule) cannot be used here: under stateless Sanctum
     * there is no `account` session guard to check against, so the current password is verified
     * manually with Hash::check. The new password is stored RAW — the Account `hashed` cast
     * hashes it on save; Hash::make would double-hash and lock the user out.
     *
     * @group Real Estate - Profile
     * @authenticated
     */
    public function changePassword(Request $request)
    {
        $account = $request->user();

        $request->validate([
            'old_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'max:60', 'confirmed', 'different:old_password'],
        ]);

        if (! Hash::check($request->input('old_password'), $account->password)) {
            throw ValidationException::withMessages([
                'old_password' => [trans('plugins/real-estate::account.credentials_do_not_match')],
            ]);
        }

        $account->update(['password' => $request->input('password')]);

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::dashboard.password_update_success'))
            ->toApiResponse();
    }

    /**
     * Update avatar
     *
     * Mirrors PublicAccountController@postAvatar: upload into the account's own media folder,
     * drop the previous avatar file, point avatar_id at the new one.
     *
     * @group Real Estate - Profile
     * @authenticated
     */
    public function updateAvatar(Request $request)
    {
        $account = $request->user();

        $request->validate([
            'avatar_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $result = RvMedia::uploadFromBlob($request->file('avatar_file'), folderSlug: $account->upload_folder);

        if ($result['error']) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($result['message'])
                ->toApiResponse();
        }

        $file = $result['data'];

        MediaFile::query()->find($account->avatar_id)?->forceDelete();

        $account->avatar_id = $file->id;
        $account->save();

        return $this
            ->httpResponse()
            ->setData([
                'account' => new AccountResource($account->refresh()),
                'avatar' => Storage::url($file->url),
            ])
            ->setMessage(trans('plugins/real-estate::dashboard.update_avatar_success'))
            ->toApiResponse();
    }

    /**
     * Delete account
     *
     * Password-confirmed and irreversible — Account has no SoftDeletes, so this is a hard
     * delete (the model's deleting hook cleans up the media folder). All tokens are revoked
     * first so no session outlives the account.
     *
     * @group Real Estate - Profile
     * @authenticated
     */
    public function destroy(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->input('password'), $account->password)) {
            throw ValidationException::withMessages([
                'password' => [trans('plugins/real-estate::account.credentials_do_not_match')],
            ]);
        }

        $account->tokens()->delete();
        $account->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/real-estate::account.account_deleted'))
            ->toApiResponse();
    }
}
