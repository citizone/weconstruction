<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Models\Invoice;
use Botble\RealEstate\Supports\InvoiceHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends BaseController
{
    /**
     * List all system invoices
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 15), 100);

        $invoices = Invoice::query()
            ->with(['account', 'payment'])
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%' . $request->input('keyword') . '%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $kw)->orWhere('customer_name', 'like', $kw)->orWhere('customer_email', 'like', $kw));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('account_id'), fn ($q) => $q->where('account_id', $request->input('account_id')))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $invoices,
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoices_retrieved'),
        ]);
    }

    /**
     * Show invoice details
     */
    public function show(int|string $id): JsonResponse
    {
        $invoice = Invoice::query()->with(['account', 'payment', 'items'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $invoice,
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_retrieved'),
        ]);
    }

    /**
     * Generate or stream invoice PDF
     */
    public function generate(int|string $id, Request $request, InvoiceHelper $invoiceHelper)
    {
        $invoice = Invoice::query()->findOrFail($id);

        if ($request->input('type') === 'print') {
            return $invoiceHelper->streamInvoice($invoice);
        }

        return $invoiceHelper->downloadInvoice($invoice);
    }

    /**
     * Delete invoice
     */
    public function destroy(int|string $id): JsonResponse
    {
        $invoice = Invoice::query()->findOrFail($id);
        $invoice->delete();

        return response()->json([
            'success' => true,
            'message' => trans('plugins/real-estate::real-estate.api_messages.invoice_deleted_success'),
        ]);
    }
}

