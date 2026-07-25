<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostBlock;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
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

        $pages = Post::query()
            ->where('type', 'page')
            ->with('author:id,name')
            ->withCount('blocks')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('q')->trim()->value();
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('visibility'), function ($query) use ($request) {
                $query->where('is_active', $request->string('visibility')->value() === 'visible');
            })
            ->orderByDesc('is_active')
            ->latest('updated_at')
            ->paginate(16)
            ->withQueryString();

        $pageQuery = Post::query()->where('type', 'page');

        return view('admin.pages.index', [
            'pages' => $pages,
            'canManage' => $request->user()->hasPermission('posts.manage'),
            'statuses' => self::STATUSES,
            'statusCounts' => (clone $pageQuery)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'visibleCount' => (clone $pageQuery)->where('is_active', true)->count(),
            'hiddenHeaderCount' => (clone $pageQuery)->where('is_header_hidden', true)->count(),
            'totalBlocks' => PostBlock::query()->whereHas('post', fn ($query) => $query->where('type', 'page'))->count(),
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

        $page = Post::create([
            ...$data,
            'type' => 'page',
            'author_id' => $request->user()->id,
            'slug' => ($data['slug'] ?? null) ?: $this->uniqueSlug($data['title']),
            'is_header_hidden' => $request->boolean('is_header_hidden'),
            'is_active' => $request->boolean('is_active', true),
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);
        $this->audit->log($request, 'page.created', $page, ['title' => $page->title]);

        return redirect()->route('pages.edit', $page)->with('success', 'Đã tạo trang tĩnh.');
    }

    public function edit(Request $request, Post $post): View
    {
        abort_unless($post->type === 'page', 404);

        return $this->editor($request, $post);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->type === 'page', 404);
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $data = $this->validated($request, $post);

        $post->update([
            ...$data,
            'slug' => ($data['slug'] ?? null) ?: $post->slug,
            'is_header_hidden' => $request->boolean('is_header_hidden'),
            'is_active' => $request->boolean('is_active'),
            'published_at' => $data['status'] === 'published' ? ($post->published_at ?? now()) : null,
        ]);
        $this->audit->log($request, 'page.updated', $post);

        return redirect()->route('pages.edit', $post)->with('success', 'Đã cập nhật trang tĩnh.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->type === 'page', 404);
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $this->audit->log($request, 'page.deleted', $post, ['title' => $post->title]);
        $post->delete();

        return redirect()->route('pages.index')->with('success', 'Đã xóa trang tĩnh.');
    }

    private function editor(Request $request, ?Post $post = null): View
    {
        abort_unless($request->user()->hasPermission('posts.manage'), 403);
        $post?->loadMissing('blocks:id,post_id,type,title,sort_order,is_active');

        return view('admin.pages.editor', [
            'item' => $post,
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
            'image' => ['nullable', 'string', 'max:500'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'is_header_hidden' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:2000'],
            'og_image' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'trang';
        $slug = $base;
        $suffix = 2;

        while (Post::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
