<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InquiryController extends Controller
{
    use HandlesAdminListing;

    public function index(Request $request): Response
    {
        $perPage = $this->resolvePerPage($request, 15);
        $query = $this->filteredQuery($request)->orderByDesc('created_at')->orderByDesc('id');

        $typeCounts = Inquiry::query()
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type')
            ->map(fn ($v): int => (int) $v)
            ->toArray();

        return Inertia::render('admin/Inquiries', [
            'inquiries' => $query->paginate($perPage)->withQueryString(),
            'counts' => [
                'all' => array_sum($typeCounts),
                'contact' => $typeCounts['contact'] ?? 0,
                'corporate' => $typeCounts['corporate'] ?? 0,
                'notify' => $typeCounts['notify'] ?? 0,
                'newsletter' => $typeCounts['newsletter'] ?? 0,
            ],
            'filters' => [
                'search' => $this->resolveSearch($request),
                'type' => (string) $request->string('type', 'all'),
                'status' => (string) $request->string('status', 'all'),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function updateStatus(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:60'],
        ]);

        $inquiry->update($validated);

        return back()->with('success', 'Inquiry status updated!');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:inquiries,id'],
            'status' => ['required', 'string', 'max:60'],
        ]);

        $count = Inquiry::query()->whereIn('id', $validated['ids'])->update(['status' => $validated['status']]);

        return back()->with('success', $count.' lead(s) marked '.$validated['status'].'.');
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();

        return back()->with('success', 'Entry deleted.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)->orderByDesc('created_at')->orderByDesc('id');
        $filename = 'orelli-inquiries-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Type', 'Ticket #', 'Name', 'Company', 'Phone', 'Email', 'Blend', 'Monthly Req', 'Message', 'Status', 'Created At']);

            foreach ($query->cursor() as $inq) {
                fputcsv($out, [
                    $inq->type,
                    $inq->ticket_no ?? '',
                    $inq->name ?? '',
                    $inq->company ?? '',
                    $inq->phone ?? '',
                    $inq->email ?? '',
                    $inq->blend_name ?? '',
                    $inq->monthly_requirement ?? '',
                    $inq->message ?? '',
                    $inq->status,
                    $inq->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Inquiry>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = Inquiry::query();
        $this->applySearchFilter($query, $this->resolveSearch($request), [
            'ticket_no',
            'name',
            'company',
            'email',
            'phone',
            'blend_name',
            'message',
        ]);

        $type = (string) $request->string('type', 'all');
        if ($type !== '' && $type !== 'all') {
            $query->where('type', $type);
        }

        $status = (string) $request->string('status', 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        return $query;
    }
}
