<?php

namespace App\Http\Controllers;

use App\Models\IntellectualProperty;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Membership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PublicDirectoryController extends Controller
{
    public function members(Request $request): Response
    {
        $type =$request->string('type')->toString();
        $search =$request->string('search')->toString();

        $members = Membership::query()
            ->with(['user.memberProfile'])
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->whereDate('ends_at', '>=', today())
            ->whereHas('user.memberProfile', function (Builder $query) use ($type, $search) {$query
                    ->when(in_array($type, ['individual', 'institution'], true), fn (Builder$profile) => $profile->where('account_type',$type))
                    ->when($search !== '', function (Builder$profile) use ($search) {$profile->where(function (Builder $nested) use ($search) {
                            $nested->where('institution_name', 'like', '\%'.$search.'%')
                                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '\%'.$search.'%'));
                        });
                    });
            })
            ->latest('starts_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Public/Members/Index', [
            'members' => $members,
            'filters' => [
                'type' => $type,
                'search' => $search,
            ],
        ]);
    }

    public function intellectualProperties(Request $request): Response
    {
        $type =$request->string('type')->toString();
        $search =$request->string('search')->toString();
        $year =$request->string('year')->toString();
        $sort =$request->string('sort', 'latest')->toString();

        $records = IntellectualProperty::query()
            ->with('user.memberProfile')
            ->when($type !== '', fn (Builder$query) => $query->where('ip_type',$type))
            ->when($year !== '', function (Builder$query) use ($year) {$query->where(function (Builder $nested) use ($year) {
                    $nested->whereYear('application_date',$year)
                        ->orWhere(function (Builder $fallback) use ($year) {$fallback->whereNull('application_date')
                                ->whereYear('created_at', $year);
                        });
                });
            })
            ->when($search !== '', function (Builder$query) use ($search) {$query->where(function (Builder $nested) use ($search) {
                    $nested->where('title', 'like', '\%'.$search.'%')
                        ->orWhere('creator', 'like', '%'.$search.'%')
                        ->orWhere('rights_holder', 'like', '%'.$search.'%');
                });
            })
            ->when($sort === 'oldest', fn (Builder $query) =>$query->oldest('application_date'))
            ->when($sort === 'title', fn (Builder $query) =>$query->orderBy('title'))
            ->when(! in_array($sort, ['oldest', 'title'], true), fn (Builder $query) =>$query->latest('application_date'))
            ->paginate(12)
            ->withQueryString();

        $byType = IntellectualProperty::query()
            ->selectRaw('ip_type, COUNT(*) as total')
            ->whereNotNull('ip_type')
            ->where('ip_type', '!=', '')
            ->groupBy('ip_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'label' => trim((string) $row->ip_type),
                'total' => (int) $row->total,
            ])
            ->values();

        $dateRows = IntellectualProperty::query()
            ->select(['application_date', 'created_at'])
            ->get();

        $allYears =$dateRows
            ->map(function ($item) {$date = $item->application_date ?: $item->created_at;

                return $date ? Carbon::parse($date)->format('Y') : null;
            })
            ->filter()
            ->countBy()
            ->sortKeys();

        $byYear =$allYears
            ->take(-6)
            ->map(fn ($total,$yr) => [
                'year' => (string) $yr,
                'total' => (int) $total,
            ])
            ->values();

        $holderTotals = [];

        foreach (IntellectualProperty::query()
            ->select('rights_holder')
            ->whereNotNull('rights_holder')
            ->cursor() as $item) {
            $name = preg_replace('/[\p{Z}\s\p{Cf}]+/u', ' ', trim((string) $item->rights_holder));
            $name = trim($name ?? (string) $item->rights_holder);

            if ($name === '') {
                continue;
            }

            // Group by normalized name tokens, independent of DB collation,
            // letter case, punctuation, or spacing differences.
            $key = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($name, 'UTF-8'));
            $key = trim($key ?? '');

            if ($key === null || $key === '') {
                continue;
            }

            // Imports can contain a single adjacent-letter typo in a long word
            // (e.g. "Muhamamdiyah"). Reuse an existing group for that variant.
            foreach (array_keys($holderTotals) as $existingKey) {
                if ($this->holderNamesMatch($key, $existingKey)) {
                    $key = $existingKey;
                    break;
                }
            }

            $holderTotals[$key] ??= ['total' => 0, 'names' => []];
            $holderTotals[$key]['total']++;
            $holderTotals[$key]['names'][$name] = ($holderTotals[$key]['names'][$name] ?? 0) + 1;
        }

        $topHolders = collect($holderTotals)
            ->filter(function (array $holder): bool {
                foreach (array_keys($holder['names']) as $name) {
                    $normalizedName = preg_replace(
                        '/[^\p{L}\p{N}]+/u',
                        '',
                        mb_strtolower($name, 'UTF-8'),
                    );

                    if ($normalizedName === null) {
                        continue;
                    }

                    foreach (['muhammadiyah', 'ahmaddahlan', 'ahmaddalan', 'aisyiyah'] as $keyword) {
                        if (str_contains($normalizedName, $keyword)) {
                            return true;
                        }
                    }
                }

                return false;
            })
            ->map(function (array $holder): array {
                $names = $holder['names'];
                uksort($names, function (string $left, string $right) use ($names): int {
                    $leftNaturalCase = preg_match_all('/\p{Ll}/u', $left) ?: 0;
                    $rightNaturalCase = preg_match_all('/\p{Ll}/u', $right) ?: 0;

                    return $rightNaturalCase <=> $leftNaturalCase
                        ?: $names[$right] <=> $names[$left]
                        ?: strcmp($left, $right);
                });

                return [
                    'name' => array_key_first($names),
                    'total' => $holder['total'],
                ];
            })
            ->sortByDesc('total')
            ->take(10)
            ->values();

        $latestYearEntry =$byYear->last();

        return Inertia::render('Public/IntellectualProperties/Index', [
            'records' => $records,
            'filters' => [
                'type' => $type,
                'search' => $search,
                'year' => $year,
                'sort' => $sort,
            ],
            'summary' => [
                'total' => IntellectualProperty::count(),
                'types' => IntellectualProperty::distinct('ip_type')->count('ip_type'),
                'members' => IntellectualProperty::distinct('user_id')->count('user_id'),
                'latest_year' => $latestYearEntry['year'] ?? date('Y'),
                'latest_year_total' => $latestYearEntry['total'] ?? 0,
            ],
            'types' => IntellectualProperty::distinct()->orderBy('ip_type')->pluck('ip_type'),
            'years' => $allYears->keys()->reverse()->values(),
            'analytics' => [
                'byType' => $byType,
                'byYear' => $byYear,
                'topHolders' => $topHolders,
            ],
        ]);
    }

    private function filteredIntellectualPropertyQuery(Request $request): Builder
    {
        $type =$request->string('type')->toString();
        $search =$request->string('search')->toString();
        $year =$request->string('year')->toString();
        $sort =$request->string('sort', 'latest')->toString();

        return IntellectualProperty::query()
            ->with('user.memberProfile')
            ->when($type !== '', fn (Builder$query) => $query->where('ip_type',$type))
            ->when($year !== '', function (Builder$query) use ($year) {$query->where(function (Builder $nested) use ($year) {
                    $nested->whereYear('application_date',$year)
                        ->orWhere(function (Builder $fallback) use ($year) {$fallback->whereNull('application_date')
                                ->whereYear('created_at', $year);
                        });
                });
            })
            ->when($search !== '', function (Builder$query) use ($search) {$query->where(function (Builder $nested) use ($search) {
                    $nested->where('title', 'like', '\%'.$search.'%')
                        ->orWhere('creator', 'like', '%'.$search.'%')
                        ->orWhere('rights_holder', 'like', '%'.$search.'%');
                });
            })
            ->when($sort === 'oldest', fn (Builder $query) =>$query->oldest('application_date'))
            ->when($sort === 'title', fn (Builder $query) =>$query->orderBy('title'))
            ->when(! in_array($sort, ['oldest', 'title'], true), fn (Builder $query) =>$query->latest('application_date'));
    }

    private function holderNamesMatch(string $left, string $right): bool
    {
        $leftWords = preg_split('/\s+/u', $left, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $rightWords = preg_split('/\s+/u', $right, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($leftWords) !== count($rightWords)) {
            return false;
        }

        $differentWords = 0;

        foreach ($leftWords as $index => $leftWord) {
            $rightWord = $rightWords[$index];

            if ($leftWord === $rightWord) {
                continue;
            }

            if (++$differentWords > 1 || ! $this->holderWordsHaveMinorTypo($leftWord, $rightWord)) {
                return false;
            }
        }

        return $differentWords === 1;
    }

    private function holderWordsHaveMinorTypo(string $left, string $right): bool
    {
        $leftChars = preg_split('//u', $left, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $rightChars = preg_split('//u', $right, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (min(count($leftChars), count($rightChars)) < 10) {
            return false;
        }

        $leftLength = count($leftChars);
        $rightLength = count($rightChars);

        if ($leftLength === $rightLength) {
            $differences = [];

            foreach ($leftChars as $index => $char) {
                if ($char !== $rightChars[$index]) {
                    $differences[] = $index;
                }
            }

            return count($differences) === 2
                && $differences[1] === $differences[0] + 1
                && $leftChars[$differences[0]] === $rightChars[$differences[1]]
                && $leftChars[$differences[1]] === $rightChars[$differences[0]];
        }

        if (abs($leftLength - $rightLength) !== 1) {
            return false;
        }

        $shorter = $leftLength < $rightLength ? $leftChars : $rightChars;
        $longer = $leftLength < $rightLength ? $rightChars : $leftChars;
        $shortIndex = 0;
        $skipped = false;

        foreach ($longer as $char) {
            if (($shorter[$shortIndex] ?? null) === $char) {
                $shortIndex++;
            } elseif ($skipped) {
                return false;
            } else {
                $skipped = true;
            }
        }

        return true;
    }

    public function exportIntellectualProperties(Request $request): StreamedResponse
    {
        $records =$this->filteredIntellectualPropertyQuery($request)->get();$filename = 'rekap-hki-aski-ptma-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($records) {$handle = fopen('php://output', 'w');

            // UTF-8 BOM agar kolom otomatis rapi saat dibuka di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'Judul Karya / Invensi',
                'Jenis HKI',
                'Pencipta',
                'Pemegang Hak',
                'Tanggal Permohonan',
                'Institusi Anggota',
                'Deskripsi',
            ]);

            foreach ($records as $index =>$item) {
                fputcsv($handle, [
                    $index + 1,$item->title,
                    $item->ip_type,$item->creator ?? '-',
                    $item->rights_holder ?? '-',
                    optional($item->application_date)->format('Y-m-d') ?? (string) $item->application_date,$item->user?->memberProfile?->institution_name ?? 'Anggota ASKI-PTMA',
                    $item->description ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
