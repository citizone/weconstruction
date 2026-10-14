<?php

namespace Botble\RealEstate\Http\Controllers\API\Account;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\Invoice;
use Botble\RealEstate\Supports\InvoiceHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Agent invoices. index/show return pure JSON; download issues a short-lived signed URL
 * that the app opens in a browser to fetch the PDF (stream()), rendered via InvoiceHelper.
 * Ownership is enforced on every query (account_id == authenticated account).
 */
class InvoiceController extends BaseController
{
    /**
     * List invoices
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function index(Request $request)
    {
        $invoices = Invoice::query()
            ->where('account_id', $request->user()->getKey())
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 50));

        return $this
            ->httpResponse()
            ->setData($invoices->through(fn (Invoice $invoice) => $this->transform($invoice)))
            ->toApiResponse();
    }

    /**
     * Get an invoice
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function show(int|string $id, Request $request)
    {
        $invoice = $this->ownedInvoice($id, $request);

        $invoice->loadMissing('items');

        return $this
            ->httpResponse()
            ->setData($this->transform($invoice, withItems: true))
            ->toApiResponse();
    }

    /**
     * Get a signed download URL for the invoice PDF
     *
     * @group Real Estate - Agent Portal
     * @authenticated
     */
    public function download(int|string $id, Request $request)
    {
        $invoice = $this->ownedInvoice($id, $request);

        $url = URL::temporarySignedRoute(
            'api.account.invoices.pdf',
            now()->addMinutes(10),
            ['id' => $invoice->getKey(), 'account' => $request->user()->getKey()]
        );

        return $this
            ->httpResponse()
            ->setData(['download_url' => $url])
            ->toApiResponse();
    }

    /**
     * Stream the invoice PDF (signed, browser). Registered in the `web` group.
     *
     * @group Real Estate - Agent Portal
     */
    public function stream(int|string $id, Request $request, InvoiceHelper $invoiceHelper)
    {
        /** @var Invoice $invoice */
        $invoice = Invoice::query()->findOrFail($id);

        abort_unless((string) $invoice->account_id === (string) $request->query('account'), 404);

        return $invoiceHelper->downloadInvoice($invoice);
    }

    protected function ownedInvoice(int|string $id, Request $request): Invoice
    {
        return Invoice::query()
            ->where('account_id', $request->user()->getKey())
            ->findOrFail($id);
    }

    protected function transform(Invoice $invoice, bool $withItems = false): array
    {
        $data = [
            'id' => $invoice->getKey(),
            'code' => $invoice->code,
            'sub_total' => $invoice->sub_total,
            'tax_amount' => $invoice->tax_amount,
            'discount_amount' => $invoice->discount_amount,
            'amount' => $invoice->amount,
            'status' => $invoice->status?->getValue(),
            'status_label' => $invoice->status?->label(),
            'coupon_code' => $invoice->coupon_code,
            'paid_at' => $invoice->paid_at?->toISOString(),
            'created_at' => $invoice->created_at?->toISOString(),
        ];

        if ($withItems) {
            $data['items'] = $invoice->items->map(fn ($item) => [
                'id' => $item->getKey(),
                'description' => $item->description,
                'amount' => $item->amount,
            ])->all();
        }

        return $data;
    }
}
