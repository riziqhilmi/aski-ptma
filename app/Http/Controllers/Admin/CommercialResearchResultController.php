<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\CommercialResearchResultsExport;
use App\Exports\CommercialResearchResultsImportTemplateExport;
use App\Imports\CommercialResearchResultsImport;
use App\Http\Requests\CommercialResearchResultRequest;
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
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CommercialResearchResult::class);
        $search = trim((string) $request->query('q', ''));

        $records = CommercialResearchResult::query()
            ->with('user.memberProfile')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('researchers', 'like', "%{$search}%")
                        ->orWhere('institution_unit', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/CommercialResearchResults/Index', [
            'records' => $records,
            'filters' => ['q' => $search],
        ]);
    }

    public function show(CommercialResearchResult $commercialResearchResult): Response
    {
        $this->authorize('view', $commercialResearchResult);

        return Inertia::render('Admin/CommercialResearchResults/Show', [
            'record' => $commercialResearchResult->load('user.memberProfile'),
        ]);
    }

    public function edit(CommercialResearchResult $commercialResearchResult): Response
    {
        $this->authorize('update', $commercialResearchResult);

        return Inertia::render('Member/CommercialResearchResults/Form', [
            'record' => $commercialResearchResult,
            'adminMode' => true,
        ]);
    }

    public function update(CommercialResearchResultRequest $request, CommercialResearchResult $commercialResearchResult): RedirectResponse
    {
        $this->authorize('update', $commercialResearchResult);
        $commercialResearchResult->update($request->validated());

        return redirect()->route('admin.commercial-research-results.show', $commercialResearchResult)
            ->with('success', 'Hasil riset berhasil diperbarui.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', CommercialResearchResult::class);
        $search = trim((string) $request->query('q', ''));
        $records = CommercialResearchResult::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('researchers', 'like', "%{$search}%")
                        ->orWhere('institution_unit', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->get();

        return Excel::download(
            new CommercialResearchResultsExport($records, true),
            'semua-hasil-riset-potensi-komersil-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function importTemplate(): BinaryFileResponse
    {
        $this->authorize('viewAny', CommercialResearchResult::class);

        return Excel::download(
            new CommercialResearchResultsImportTemplateExport(true),
            'template-import-hasil-riset-potensi-komersil-admin.xlsx',
        );
    }

    public function import(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', CommercialResearchResult::class);
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV yang akan diimpor.',
            'file.mimes' => 'File harus berformat XLSX atau CSV.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $import = new CommercialResearchResultsImport();

        try {
            DB::transaction(fn () => Excel::import($import, $request->file('file')));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['file' => 'File gagal diproses. Periksa format kolom, email Member, dan isi data.']);
        }

        return redirect()->route('admin.commercial-research-results.index')
            ->with('success', $import->count().' hasil riset berhasil diimpor.');
    }
}
