<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklMemorandum;
use App\Models\PklPartner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPartnerController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'berakhir'])],
        ]);
        $search = $validated['q'] ?? '';
        $status = $validated['status'] ?? '';
        $today = now()->toDateString();
        $filterMemoranda = function (Builder|Relation $query) use ($status, $today): Builder|Relation {
            if ($status === 'aktif') {
                $query->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
            } elseif ($status === 'berakhir') {
                $query->whereDate('ends_on', '<', $today);
            }

            return $query;
        };

        $partners = PklPartner::query()
            ->whereHas('memoranda', $filterMemoranda)
            ->with(['memoranda' => fn (Relation $query) => $filterMemoranda($query)->orderByDesc('starts_on')->orderByDesc('id')])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('business_field', 'like', '%'.$search.'%'),
            ))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (PklPartner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'business_field' => $partner->business_field,
                'address' => $partner->address,
                'memoranda' => $partner->memoranda->map(fn (PklMemorandum $memorandum): array => [
                    'id' => $memorandum->id,
                    'title' => $memorandum->title ?: 'Memorandum of Understanding',
                    'agreement_number' => $memorandum->agreement_number,
                    'starts_on' => $memorandum->starts_on?->toDateString(),
                    'ends_on' => $memorandum->ends_on?->toDateString(),
                    'is_public' => $memorandum->is_public,
                    'file_url' => $memorandum->is_public
                        && $memorandum->file_path
                        && Storage::disk('local')->exists($memorandum->file_path)
                        ? route('pkl.memoranda.file', $memorandum)
                        : null,
                ]),
            ]);

        return Inertia::render('pkl/partners/index', [
            'partners' => $partners,
            'filters' => ['q' => $search, 'status' => $status],
            'statistics' => [
                'partners' => PklPartner::query()->whereHas('memoranda')->count(),
                'agreements' => PklMemorandum::query()->count(),
                'publicFiles' => PklMemorandum::query()->where('is_public', true)->whereNotNull('file_path')->count(),
            ],
        ]);
    }

    public function file(PklMemorandum $memorandum): StreamedResponse
    {
        abort_unless($memorandum->is_public && filled($memorandum->file_path), 404);
        abort_unless(Storage::disk('local')->exists($memorandum->file_path), 404);

        return Storage::disk('local')->download(
            $memorandum->file_path,
            $memorandum->original_file_name ?: basename($memorandum->file_path),
        );
    }
}
