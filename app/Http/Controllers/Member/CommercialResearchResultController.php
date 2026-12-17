<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommercialResearchResultRequest;
use App\Imports\CommercialResearchResultsImport;
use App\Exports\CommercialResearchResultsExport;
use App\Exports\CommercialResearchResultsImportTemplateExport;
use App\Models\CommercialResearchResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Inertia\Inertia;
use Inertia\Response;

class CommercialResearchResultController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $this->authorize('viewAny', CommercialResearchResult::class);

        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Member/CommercialResearchResults/Index', [
            'records' => $request->user()->commercialResearchResults()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('researchers', 'like', "%{$search}%")
                        ->orWhere('institution_unit', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%")
                        ->orWhere('funding_source', 'like', "%{$search}%");
                }))
                ->latest()->paginate(10)->withQueryString(),
            'filters' => ['q' => $search],
            'canCreate' => $request->user()->hasVerifiedMembershipPayment(),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->hasVerifiedMembershipPayment()) {
            return redirect()->route('member.commercial-research-results.index');
        }

        $this->authorize('create', CommercialResearchResult::class);

        return Inertia::render('Member/CommercialResearchResults/Form', ['record' => null]);
    }

    public function store(CommercialResearchResultRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedMembershipPayment()) {
            return redirect()->route('member.commercial-research-results.index');
        }

        $this->authorize('create', CommercialResearchResult::class);
        $request->user()->commercialResearchResults()->create([
            ...$request->validated(),
            'commercial_potential' => '',
        ]);

        return redirect()->route('member.commercial-research-results.index')
            ->with('success', 'Hasil riset berhasil disimpan.');
    }

    public function edit(Request $request, CommercialResearchResult $commercialResearchResult): Response|RedirectResponse
    {
        $this->authorize('update', $commercialResearchResult);

        return Inertia::render('Member/CommercialResearchResults/Form', ['record' => $commercialResearchResult]);
    }

    public function update(CommercialResearchResultRequest $request, CommercialResearchResult $commercialResearchResult): RedirectResponse
    {
        $this->authorize('update', $commercialResearchResult);
        $commercialResearchResult->update($request->validated());

        return redirect()->route('member.commercial-research-results.index')
            ->with('success', 'Hasil riset berhasil diperbarui.');
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! $request->user()->hasVerifiedMembershipPayment()) {
            return redirect()->route('member.commercial-research-results.index');
        }

        $this->authorize('viewAny', CommercialResearchResult::class);

        return Excel::download(
            new CommercialResearchResultsExport($request->user()->commercialResearchResults()->latest()->get()),
            'hasil-riset-potensi-komersil-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function importTemplate(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! $request->user()->hasVerifiedMembershipPayment()) {
            return redirect()->route('member.commercial-research-results.index');
        }

        $this->authorize('create', CommercialResearchResult::class);

        return Excel::download(new CommercialResearchResultsImportTemplateExport(), 'template-hasil-riset-potensi-komersil.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedMembershipPayment()) {
            return redirect()->route('member.commercial-research-results.index');
        }

        $this->authorize('create', CommercialResearchResult::class);
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV yang akan diimpor.',
            'file.mimes' => 'File harus berformat XLSX atau CSV.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $import = new CommercialResearchResultsImport((int) $request->user()->getKey());

        try {
            DB::transaction(fn () => Excel::import($import, $request->file('file')));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['file' => 'File gagal diproses. Periksa format kolom dan isi data hasil riset.']);
        }

        return redirect()->route('member.commercial-research-results.index')
            ->with('success', $import->count().' hasil riset berhasil diimpor ke akun Anda.');
    }
}
