<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\PaymentSetting;
use App\Services\InvoiceQrCode;

class InvoiceController extends Controller
{
    public function index(): Response { return Inertia::render('Member/Invoices/Index', ['invoices' => request()->user()->invoices()->whereIn('status', array_keys(Invoice::statusLabels()))->latest()->paginate(10), 'statusLabels' => Invoice::statusLabels()]); }
    public function show(Invoice $invoice): Response { abort_unless(array_key_exists($invoice->status, Invoice::statusLabels()), 404); $this->authorize('view', $invoice); $invoice->load(['user', 'payments', 'application']); return Inertia::render('Member/Invoices/Show', ['invoice' => $invoice, 'paymentSetting' => PaymentSetting::current(), 'statusLabels' => Invoice::statusLabels(), 'paymentStatusLabels' => \App\Models\Payment::statusLabels()]); }
    public function pdf(Invoice $invoice)
    {
        abort_unless(array_key_exists($invoice->status, Invoice::statusLabels()), 404);
        $this->authorize('view', $invoice);
        $invoice->load(['user', 'payments']);
        $qrCodePath = app(InvoiceQrCode::class)->temporaryPngPath($invoice->public_url);

        try {
            $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice, 'setting' => PaymentSetting::current(), 'qrCodePath' => $qrCodePath, 'title' => 'INVOICE TAGIHAN']);
            $contents = $pdf->output();
        } finally {
            @unlink($qrCodePath);
        }

        return response()->streamDownload(
            static function () use ($contents) {
                echo $contents;
            },
            $invoice->number.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
}
