<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    private const STATUSES = [
        'draft' => 'Bản nháp',
        'published' => 'Đã xuất bản',
        'archived' => 'Lưu trữ',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('posts.view'), 403);

        $posts = Post::query()
            ->where('type', 'article')
            ->with(['author:id,name', 'categories:id,name'])
            ->withCount('blocks')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('q')->trim()->value();
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('category'), fn ($query) => $query->whereHas(
                'categories',
                fn ($query) => $query->whereKey($request->integer('category'))
            ))
            ->latest('updated_at')
            ->paginate(18)
            ->withQueryString();

        $articleQuery = Post::query()->where('type', 'article');

        return view('admin.posts.index', [
            'posts' => $posts,
            'categories' => PostCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'canManage' => $request->user()->hasPermission('posts.manage'),
            'statuses' => self::STATUSES,
            'statusCounts' => (clone $articleQuery)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'publishedThisMonth' => (clone $articleQuery)
                ->where('status', 'published')
                ->whereBetween('published_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->editor($request);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $data = $this->validated($request);
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids']);

        $post = Post::create([
            ...$data,
            'type' => 'article',
            'author_id' => $request->user()->id,
            'slug' => ($data['slug'] ?? null) ?: $this->uniqueSlug($data['title']),
            'is_header_hidden' => false,
            'is_active' => $request->boolean('is_active', true),
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);
        $post->categories()->sync($categoryIds);
        $this->audit->log($request, 'article.created', $post, ['title' => $post->title]);

        return redirect()->route('posts.edit', $post)->with('success', 'Đã tạo bài viết.');
    }

    public function edit(Request $request, Post $post): View
    {
        abort_unless($post->type === 'article', 404);

        return $this->editor($request, $post);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->type === 'article', 404);
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $data = $this->validated($request, $post);
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids']);

        $post->update([
            ...$data,
            'slug' => ($data['slug'] ?? null) ?: $post->slug,
            'is_active' => $request->boolean('is_active'),
            'published_at' => $data['status'] === 'published' ? ($post->published_at ?? now()) : null,
        ]);
        $post->categories()->sync($categoryIds);
        $this->audit->log($request, 'article.updated', $post);

        return redirect()->route('posts.edit', $post)->with('success', 'Đã cập nhật bài viết.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->type === 'article', 404);
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $this->audit->log($request, 'article.deleted', $post, ['title' => $post->title]);
        $post->delete();

        return redirect()->route('posts.index')->with('success', 'Đã xóa bài viết.');
    }

    private function editor(Request $request, ?Post $post = null): View
    {
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $post?->loadMissing(['categories:id,name']);

        return view('admin.posts.editor', [
            'item' => $post,
            'categories' => PostCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('posts', 'slug')->ignore($post),
            ],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string', 'max:2000000'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'reading_time' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:2000'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:post_categories,id'],
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'bai-viet';
        $slug = $base;
        $suffix = 2;

        while (Post::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
