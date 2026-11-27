<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptService
{
    /**
     * Generate PDF stream/download for an order receipt.
     */
    public function generatePdf(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->load(['items', 'seller', 'user']);

        return Pdf::loadView('receipts.thermal', [
            'order' => $order,
            'autoPrint' => false,
        ])->setPaper([0, 0, 226.77, 600], 'portrait'); // 80mm thermal receipt dimensions
    }

    /**
     * Build either a browser thermal print view (?mode=print) or a downloadable PDF response.
     */
    public function buildReceiptResponse(Order $order, ?string $mode = null): mixed
    {
        if ($mode === 'print') {
            $order->load(['items', 'seller', 'user']);

            return response()->view('receipts.thermal', [
                'order' => $order,
                'autoPrint' => true,
            ]);
        }

        return $this->generatePdf($order)->download("struk-{$order->order_number}.pdf");
    }
}
