<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\PaymentSetting;
use App\Services\InvoiceQrCode;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => Invoice::with('user')
                ->whereIn('status', array_keys(Invoice::statusLabels()))
                ->when(array_key_exists($status, Invoice::statusLabels()), fn ($query) => $query->where('status', $status))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('number', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%"));
                    });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'filters' => ['status' => $status, 'q' => $search],
            'statusLabels' => Invoice::statusLabels(),
        ]);
    }

    public function pdf(Invoice $invoice)
    {
        abort_unless(array_key_exists($invoice->status, Invoice::statusLabels()), 404);
        $this->authorize('view', $invoice);
        $invoice->load(['user', 'payments', 'application']);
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

    public function view(Invoice $invoice): Response
    {
        abort_unless(array_key_exists($invoice->status, Invoice::statusLabels()), 404);
        $this->authorize('view', $invoice);
        $invoice->load(['user', 'payments', 'application']);
        return Inertia::render('Admin/Invoices/Show', ['invoice' => $invoice, 'paymentSetting' => PaymentSetting::current(), 'statusLabels' => Invoice::statusLabels(), 'paymentStatusLabels' => \App\Models\Payment::statusLabels()]);
    }
}
