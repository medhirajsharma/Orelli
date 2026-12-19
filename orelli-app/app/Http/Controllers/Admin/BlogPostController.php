<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\BlogHtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    use HandlesAdminListing;

    private const IMAGE_RULES = ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];

    private const IMAGE_MESSAGES = [
        'mimes' => 'Please choose a JPG, PNG, WEBP or GIF image.',
        'max' => 'Each image must be 5 MB or smaller.',
    ];

    public function index(Request $request): Response
    {
        $perPage = $this->resolvePerPage($request, 15);
        $search = $this->resolveSearch($request);
        $status = (string) $request->string('status', 'all');

        $query = BlogPost::query()->select([
            'id', 'title', 'slug', 'category', 'author', 'cover_image', 'status', 'published_at', 'updated_at',
        ]);
        $this->applySearchFilter($query, $search, ['title', 'category', 'author']);
        if (in_array($status, [BlogPost::DRAFT, BlogPost::PUBLISHED], true)) {
            $query->where('status', $status);
        }

        return Inertia::render('admin/Blog', [
            'posts' => $query->orderByDesc('updated_at')->orderByDesc('id')->paginate($perPage)->withQueryString(),
            'counts' => [
                'all' => BlogPost::query()->count(),
                'published' => BlogPost::query()->where('status', BlogPost::PUBLISHED)->count(),
                'draft' => BlogPost::query()->where('status', BlogPost::DRAFT)->count(),
            ],
            'filters' => ['search' => $search, 'status' => $status, 'per_page' => $perPage],
        ]);
    }

    public function create(): Response
    {
        return $this->editor(null);
    }

    public function edit(BlogPost $post): Response
    {
        return $this->editor($post);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = BlogPost::query()->create($this->validatePost($request));

        return redirect()->route('admin.blog.edit', $post)->with('success', $this->savedMessage($post));
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $post->update($this->validatePost($request, $post));

        return redirect()->route('admin.blog.edit', $post)->with('success', $this->savedMessage($post));
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('admin.blog')->with('success', 'Blog post deleted.');
    }

    /** Images placed inside the article by the editor. */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', ...self::IMAGE_RULES]], self::IMAGE_MESSAGES);

        return response()->json(['url' => $this->storeImage($request->file('image'))]);
    }

    private function editor(?BlogPost $post): Response
    {
        return Inertia::render('admin/BlogEditor', [
            'post' => $post,
            'categories' => BlogPost::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    private function savedMessage(BlogPost $post): string
    {
        return $post->isPublished() ? 'Post saved. It is live on the website.' : 'Draft saved. It is not visible on the website yet.';
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, ?BlogPost $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'content' => ['nullable', 'string', 'max:900000'],
            'cover' => ['nullable', ...self::IMAGE_RULES],
            'remove_cover' => ['sometimes', 'boolean'],
            'cover_alt' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:60'],
            'author' => ['nullable', 'string', 'max:80'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_keywords' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::in([BlogPost::DRAFT, BlogPost::PUBLISHED])],
        ], [
            'slug.regex' => 'The page link can only use small letters, numbers and hyphens, e.g. my-first-post.',
            'slug.unique' => 'Another post already uses this page link.',
            'cover.mimes' => self::IMAGE_MESSAGES['mimes'],
            'cover.max' => self::IMAGE_MESSAGES['max'],
        ]);

        $data['content'] = (new BlogHtmlSanitizer)->clean($data['content'] ?? '');
        $hasContent = (new BlogPost(['content' => $data['content']]))->plainText() !== '' || str_contains($data['content'], '<img');
        if ($data['status'] === BlogPost::PUBLISHED && ! $hasContent) {
            throw ValidationException::withMessages(['content' => 'Write the article before publishing, or save it as a draft.']);
        }

        $data['slug'] = ($data['slug'] ?? '') ?: ($post->slug ?? BlogPost::uniqueSlug($data['title']));

        if ($request->hasFile('cover')) {
            $data['cover_image'] = $this->storeImage($request->file('cover'));
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_image'] = null;
        }
        unset($data['cover'], $data['remove_cover']);

        // The first publish date stays, even if the post goes back to draft for a while.
        if ($data['status'] === BlogPost::PUBLISHED && ! $post?->published_at) {
            $data['published_at'] = now();
        }

        return $data;
    }

    /**
     * Returns a site-relative URL, so articles keep working when the domain changes.
     */
    private function storeImage(UploadedFile $file): string
    {
        $path = $file->store('blog', 'public');
        abort_if($path === false, 500, 'The image could not be saved.');

        return '/storage/'.$path;
    }
}
