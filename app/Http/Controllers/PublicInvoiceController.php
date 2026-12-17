<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\View\View;

class PublicInvoiceController extends Controller
{
    public function show(string $token): View
    {
        $invoice = Invoice::query()
            ->select(['id', 'number', 'amount', 'duration_months', 'issued_at', 'due_at', 'status'])
            ->where('public_token', $token)
            ->whereIn('status', array_keys(Invoice::statusLabels()))
            ->firstOrFail();

        return view('public.invoice', compact('invoice'));
    }
}
