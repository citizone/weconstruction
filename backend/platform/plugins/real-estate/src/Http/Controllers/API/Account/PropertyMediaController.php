<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Media\Chunks\Exceptions\UploadMissingFileException;
use Botble\Media\Chunks\Handler\DropZoneUploadHandler;
use Botble\Media\Chunks\Receiver\FileReceiver;
use Botble\Media\Facades\RvMedia;
use Botble\RealEstate\Http\Controllers\API\Account\Concerns\InteractsWithAccountProperty;
use Botble\RealEstate\Http\Resources\AccountPropertyResource;
use Botble\RealEstate\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Throwable;

/**
 * Media upload for the agent portal — property images plus the generic (chunk-aware)
 * uploader that mirrors PublicAccountController@postUpload. Kept separate from the CRUD
 * controller so neither file grows unwieldy. All uploads land in the account's own folder.
 */
class PropertyMediaController extends BaseController
{
    use InteractsWithAccountProperty;

    /**
     * Upload images onto a property
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function uploadImages(int|string $id, Request $request)
    {
        $property = $this->ownedQuery($request)->findOrFail($id);

        $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var Account $account */
        $account = $request->user();
        $uploaded = $property->images ?? [];

        foreach ($request->file('images', []) as $file) {
            $result = RvMedia::handleUpload($file, 0, $account->upload_folder);

            if (! $result['error']) {
                $uploaded[] = $result['data']->url;
            }
        }

        $property->images = array_values($uploaded);
        $property->save();

        return $this
            ->httpResponse()
            ->setData(new AccountPropertyResource($this->loadDetail($property->refresh())))
            ->setMessage(trans('core/base::notices.update_success_message'))
            ->toApiResponse();
    }

    /**
     * Upload a single media file to the account folder (chunk-aware)
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function upload(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        if (setting('media_chunk_enabled') != '1') {
            $request->validate([
                'file.0' => ['required', 'image', 'mimes:jpg,jpeg,png,webp'],
            ]);

            $result = RvMedia::handleUpload(Arr::first($request->file('file')), 0, $account->upload_folder);

            if ($result['error']) {
                return $this->httpResponse()->setError()->setMessage($result['message'])->toApiResponse();
            }

            return $this->httpResponse()->setData($result['data'])->toApiResponse();
        }

        try {
            $receiver = new FileReceiver('file', $request, DropZoneUploadHandler::class);

            if ($receiver->isUploaded() === false) {
                throw new UploadMissingFileException();
            }

            $save = $receiver->receive();

            if ($save->isFinished()) {
                $result = RvMedia::handleUpload($save->getFile(), 0, $account->upload_folder);

                if ($result['error']) {
                    return $this->httpResponse()->setError()->setMessage($result['message'])->toApiResponse();
                }

                return $this->httpResponse()->setData($result['data'])->toApiResponse();
            }

            return response()->json([
                'done' => $save->handler()->getPercentageDone(),
                'status' => true,
            ]);
        } catch (Throwable $exception) {
            return $this->httpResponse()->setError()->setMessage($exception->getMessage())->toApiResponse();
        }
    }
}
