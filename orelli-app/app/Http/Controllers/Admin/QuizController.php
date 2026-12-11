<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Blend;
use App\Models\QuizQuestion;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    use HandlesAdminListing;

    public function index(Request $request): Response
    {
        OrelliDataSeeder::ensureSeeded();

        $perPage = $this->resolvePerPage($request, 15);
        $search = $this->resolveSearch($request);
        $status = (string) $request->string('status', 'all');

        $questionQuery = QuizQuestion::query();
        $this->applySearchFilter($questionQuery, $search, [
            'question_key',
            'topic',
            'category_label',
            'question_text',
        ]);
        if ($status === 'active') {
            $questionQuery->where('is_active', true);
        } elseif ($status === 'hidden') {
            $questionQuery->where('is_active', false);
        }

        return Inertia::render('admin/Quiz', [
            'questions' => $questionQuery->orderBy('sort_order')->orderBy('id')->paginate($perPage)->withQueryString(),
            'blends' => Blend::query()->orderBy('sort_order')->orderBy('id')->get([
                'id',
                'name',
                'slug',
                'color',
                'intensity',
                'roast',
                'tasting_notes',
                'tag',
                'quiz_key',
                'quiz_badge',
                'quiz_notes',
                'quiz_desc',
                'is_active',
                'in_stock',
            ]),
            // All keys (incl. soft-deleted: the unique index still covers them) so the UI can suggest the next free key.
            'questionKeys' => QuizQuestion::withTrashed()->pluck('question_key')->values()->all(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        QuizQuestion::query()->create($this->validateQuestion($request));

        return back()->with('success', 'Quiz question added!');
    }

    public function update(Request $request, QuizQuestion $quizQuestion): RedirectResponse
    {
        $quizQuestion->update($this->validateQuestion($request, $quizQuestion->id));

        return back()->with('success', 'Quiz question updated!');
    }

    public function destroy(QuizQuestion $quizQuestion): RedirectResponse
    {
        $quizQuestion->delete();

        return back()->with('success', 'Quiz question deleted.');
    }

    public function updateMapping(Request $request, Blend $blend): RedirectResponse
    {
        $quizKey = trim((string) $request->input('quiz_key', ''));
        $request->merge(['quiz_key' => $quizKey !== '' ? strtolower($quizKey) : null]);

        $validated = $request->validate([
            'quiz_key' => [
                'nullable',
                'string',
                'max:40',
                'regex:/^[a-z0-9_-]*$/',
                Rule::unique('blends', 'quiz_key')->whereNull('deleted_at')->ignore($blend->id),
            ],
            'quiz_badge' => ['nullable', 'string', 'max:80'],
            'quiz_notes' => ['nullable', 'string', 'max:255'],
            'quiz_desc' => ['nullable', 'string', 'max:1000'],
        ]);

        $blend->update([
            'quiz_key' => $validated['quiz_key'] ?? null,
            'quiz_badge' => ($validated['quiz_badge'] ?? null) ?: null,
            'quiz_notes' => ($validated['quiz_notes'] ?? null) ?: null,
            'quiz_desc' => ($validated['quiz_desc'] ?? null) ?: null,
        ]);

        return back()->with('success', 'Quiz product mapping updated for '.$blend->name.'!');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuestion(Request $request, ?int $ignoreId = null): array
    {
        $keyRule = $ignoreId
            ? 'unique:quiz_questions,question_key,'.$ignoreId
            : 'unique:quiz_questions,question_key';

        return $request->validate([
            'question_key' => ['required', 'string', 'max:20', $keyRule],
            'topic' => ['required', 'string', 'max:100'],
            'category_label' => ['required', 'string', 'max:140'],
            'question_text' => ['required', 'string', 'max:255'],
            'options_json' => ['required', 'array', 'min:1'],
            'options_json.*.code' => ['required', 'string', 'max:5'],
            'options_json.*.title' => ['required', 'string', 'max:160'],
            'options_json.*.subtitle' => ['required', 'string', 'max:255'],
            'options_json.*.scores' => ['present', 'array'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
