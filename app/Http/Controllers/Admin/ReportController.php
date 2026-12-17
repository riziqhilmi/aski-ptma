<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\AdminReportExport;
use App\Models\Article;
use App\Models\IntellectualProperty;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required', 'string', 'distinct', 'in:members,payments,hki,articles'],
        ]);
        $periodStart = $validated['period_start'] ?? null;
        $periodEnd = $validated['period_end'] ?? null;
        if ($periodStart && $periodEnd && $periodEnd < $periodStart) {
            throw ValidationException::withMessages(['period_end' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.']);
        }
        $categories = array_values(array_unique($validated['categories']));
        $categoryLabels = [
            'members' => 'anggota',
            'payments' => 'pembayaran',
            'hki' => 'hki',
            'articles' => 'berita-terbit',
        ];
        $filenameParts = collect($categories)->map(fn (string $category) => $categoryLabels[$category])->all();
        $periodPart = $periodStart || $periodEnd
            ? '-'.($periodStart ?: 'awal').'-'.($periodEnd ?: 'akhir')
            : '-semua-periode';
        $filename = 'laporan-aski-'.Str::slug(implode('-', $filenameParts)).$periodPart.'.xlsx';

        return Excel::download(new AdminReportExport($periodStart, $periodEnd, $categories), $filename);
    }

    public function index(Request $request): Response
    {
        $periodStart = $request->date('period_start');
        $periodEnd = $request->date('period_end');

        $memberships = Membership::with('user.memberProfile')
            ->where('status', 'active')
            ->when($periodStart, fn (Builder $query) => $query->whereDate('starts_at', '>=', $periodStart))
            ->when($periodEnd, fn (Builder $query) => $query->whereDate('starts_at', '<=', $periodEnd));

        $payments = Payment::with(['user', 'invoice'])
            ->when($periodStart, fn (Builder $query) => $query->whereDate('created_at', '>=', $periodStart))
            ->when($periodEnd, fn (Builder $query) => $query->whereDate('created_at', '<=', $periodEnd));

        $hki = IntellectualProperty::with('user.memberProfile')
            ->when($periodStart, fn (Builder $query) => $query->whereDate('application_date', '>=', $periodStart))
            ->when($periodEnd, fn (Builder $query) => $query->whereDate('application_date', '<=', $periodEnd));

        $articles = Article::with('author')
            ->where('status', Article::STATUS_PUBLISHED)
            ->when($periodStart, fn (Builder $query) => $query->whereDate('published_at', '>=', $periodStart))
            ->when($periodEnd, fn (Builder $query) => $query->whereDate('published_at', '<=', $periodEnd));

        return Inertia::render('Admin/Reports/Index', [
            'filters' => [
                'period_start' => $request->input('period_start', ''),
                'period_end' => $request->input('period_end', ''),
            ],
            'paymentStatusLabels' => Payment::statusLabels(),
            'summary' => [
                'members' => (clone $memberships)->distinct('user_id')->count('user_id'),
                'payments' => (clone $payments)->count(),
                'verified_payment_amount' => (float) Invoice::whereIn(
                    'id',
                    (clone $payments)->where('payments.status', Payment::VERIFIED)->select('payments.invoice_id')->distinct(),
                )->sum('amount'),
                'hki' => (clone $hki)->count(),
                'published_articles' => (clone $articles)->count(),
            ],
            'memberships' => (clone $memberships)->latest('starts_at')->limit(8)->get(),
            'payments' => (clone $payments)->latest()->limit(8)->get(),
            'hkiRecords' => (clone $hki)->latest('application_date')->limit(8)->get(),
            'articles' => (clone $articles)->latest('published_at')->limit(8)->get(),
        ]);
    }
}
