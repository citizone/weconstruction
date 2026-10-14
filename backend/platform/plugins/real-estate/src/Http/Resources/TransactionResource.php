<?php

namespace Botble\RealEstate\Http\Resources;

use Botble\RealEstate\Models\Transaction;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            // The credits column is unsigned, so the app can't infer spend-vs-earn from the
            // sign — send the enum explicitly. Uppercased to match the app's "ADD"/"REMOVE"
            // discriminator.
            'type' => $this->type ? strtoupper($this->type->getValue()) : null,
            // getDescription() embeds an HTML <span> for the web dashboard — strip it so the
            // app doesn't render literal markup inside <Text>.
            'description' => strip_tags($this->getDescription()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
