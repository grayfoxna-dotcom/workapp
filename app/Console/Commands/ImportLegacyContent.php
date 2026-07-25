<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\PostBlock;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class ImportLegacyContent extends Command
{
    protected $signature = 'legacy:import-content
        {--source=kbtech_db : Database staging chứa dữ liệu website cũ}
        {--assets : Sao chép các ảnh được nội dung tham chiếu}';

    protected $description = 'Nhập bài viết, trang tĩnh và dự án từ website KBTECH cũ';

    public function handle(): int
    {
        $source = (string) $this->option('source');

        if (! preg_match('/^[a-zA-Z0-9_]+$/', $source)) {
            $this->error('Tên database nguồn không hợp lệ.');

            return self::FAILURE;
        }

        $this->guardSourceDatabase($source);

        $admin = User::query()->where('email', 'admin@appwork.local')->first()
            ?? User::query()->whereHas('role', fn ($query) => $query->where('name', 'admin'))->first();

        if (! $admin) {
            $this->error('Không tìm thấy tài khoản quản trị để gán tác giả và quản lý dự án.');

            return self::FAILURE;
        }

        $protectedBefore = [
            'tasks' => DB::table('tasks')->count(),
            'sticky_notes' => DB::table('sticky_notes')->count(),
        ];
        $copiedAssets = [];

        $summary = DB::transaction(function () use ($source, $admin, &$copiedAssets): array {
            $categoryMap = $this->importCategories($source);
            [$postMap, $postsImported] = $this->importPosts($source, $admin->id, $copiedAssets);
            $blocksImported = $this->importBlocks($source, $postMap, $copiedAssets);
            $this->importCategoryAssignments($source, $postMap, $categoryMap);
            $projectsImported = $this->importProjects($source, $admin->id, $copiedAssets);

            return [
                'articles' => Post::query()->where('type', 'article')->whereNotNull('legacy_source_id')->count(),
                'pages' => Post::query()->where('type', 'page')->whereNotNull('legacy_source_id')->count(),
                'posts_imported' => $postsImported,
                'blocks' => PostBlock::query()->whereNotNull('legacy_source_id')->count(),
                'blocks_imported' => $blocksImported,
                'categories' => PostCategory::query()->whereNotNull('legacy_source_id')->count(),
                'projects' => Project::query()->whereNotNull('legacy_source_id')->count(),
                'projects_imported' => $projectsImported,
            ];
        });

        $protectedAfter = [
            'tasks' => DB::table('tasks')->count(),
            'sticky_notes' => DB::table('sticky_notes')->count(),
        ];

        if ($protectedBefore !== $protectedAfter) {
            throw new RuntimeException('Dữ liệu Công việc hoặc Stick note đã thay đổi ngoài dự kiến.');
        }

        $this->components->info('Đã nhập dữ liệu website cũ vào AppWork.');
        $this->table(
            ['Hạng mục', 'Tổng dữ liệu legacy', 'Mới nhập'],
            [
                ['Bài viết', $summary['articles'], $summary['posts_imported']],
                ['Trang tĩnh', $summary['pages'], '—'],
                ['Khối nội dung', $summary['blocks'], $summary['blocks_imported']],
                ['Danh mục', $summary['categories'], '—'],
                ['Dự án', $summary['projects'], $summary['projects_imported']],
                ['Ảnh đã sao chép', count($copiedAssets), count($copiedAssets)],
            ]
        );
        $this->line("Công việc: {$protectedAfter['tasks']} · Stick note: {$protectedAfter['sticky_notes']} (không thay đổi)");

        return self::SUCCESS;
    }

    private function guardSourceDatabase(string $source): void
    {
        $tables = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $source)
            ->whereIn('TABLE_NAME', ['posts', 'post_blocks', 'post_categories', 'post_post_category', 'projects'])
            ->pluck('TABLE_NAME');

        if ($tables->count() !== 5) {
            throw new RuntimeException("Database {$source} chưa có đủ bảng cần nhập.");
        }
    }

    /**
     * @return array<int, int>
     */
    private function importCategories(string $source): array
    {
        $map = [];
        $legacyCategories = DB::table("{$source}.post_categories")->orderBy('id')->get();

        foreach ($legacyCategories as $legacy) {
            $category = PostCategory::query()->firstOrCreate(
                ['legacy_source_id' => $legacy->id],
                [
                    'name' => $legacy->name,
                    'slug' => $this->uniqueCategorySlug($legacy->slug, $legacy->id),
                    'description' => $legacy->description,
                    'image' => $legacy->image,
                    'is_active' => (bool) $legacy->is_active,
                    'sort_order' => $legacy->sort_order,
                ]
            );
            $map[$legacy->id] = $category->id;
        }

        foreach ($legacyCategories as $legacy) {
            if ($legacy->parent_id && isset($map[$legacy->parent_id], $map[$legacy->id])) {
                PostCategory::query()->whereKey($map[$legacy->id])->update(['parent_id' => $map[$legacy->parent_id]]);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, true>  $copiedAssets
     * @return array{array<int, int>, int}
     */
    private function importPosts(string $source, int $adminId, array &$copiedAssets): array
    {
        $map = [];
        $imported = 0;
        $legacyBlocks = DB::table("{$source}.post_blocks")
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('post_id');

        foreach (DB::table("{$source}.posts")->orderBy('id')->get() as $legacy) {
            $post = Post::query()->where('legacy_source_id', $legacy->id)->first();

            if (! $post) {
                $post = new Post;
                $post->fill([
                    'legacy_source_id' => $legacy->id,
                    'author_id' => $adminId,
                    'type' => $legacy->type === 'page' ? 'page' : 'article',
                    'title' => $legacy->title,
                    'slug' => $this->uniquePostSlug($legacy->slug, $legacy->id),
                    'excerpt' => $legacy->summary,
                    'content' => $this->extractPrimaryContent($legacy, $legacyBlocks->get($legacy->id, collect())),
                    'seo_title' => $legacy->seo_title,
                    'meta_keywords' => $legacy->meta_keywords,
                    'meta_description' => $legacy->meta_description,
                    'reading_time' => $legacy->reading_time,
                    'image' => $this->normalizeAssetPath($legacy->image),
                    'image_alt' => $legacy->image_alt,
                    'is_header_hidden' => (bool) $legacy->is_header_hidden,
                    'is_active' => (bool) $legacy->is_active,
                    'og_title' => $legacy->og_title,
                    'og_description' => $legacy->og_description,
                    'og_image' => $this->normalizeAssetPath($legacy->og_image),
                    'status' => match ($legacy->status) {
                        'published' => 'published',
                        'hidden' => 'archived',
                        default => 'draft',
                    },
                    'published_at' => $legacy->published_at,
                ]);
                $post->forceFill([
                    'created_at' => $legacy->created_at,
                    'updated_at' => $legacy->updated_at,
                ])->save();
                $imported++;
            }

            $map[$legacy->id] = $post->id;

            if ($this->option('assets')) {
                $this->copyAsset($legacy->image, $copiedAssets);
                $this->copyAsset($legacy->og_image, $copiedAssets);
            }
        }

        return [$map, $imported];
    }

    /**
     * @param  array<int, int>  $postMap
     * @param  array<string, true>  $copiedAssets
     */
    private function importBlocks(string $source, array $postMap, array &$copiedAssets): int
    {
        $imported = 0;

        foreach (DB::table("{$source}.post_blocks")->orderBy('post_id')->orderBy('sort_order')->get() as $legacy) {
            if (! isset($postMap[$legacy->post_id])) {
                continue;
            }

            $content = json_decode((string) $legacy->content, true);
            if (! is_array($content)) {
                $content = ['raw' => $legacy->content];
            }

            $block = PostBlock::query()->firstOrCreate(
                ['legacy_source_id' => $legacy->id],
                [
                    'post_id' => $postMap[$legacy->post_id],
                    'type' => $legacy->type,
                    'title' => $legacy->title,
                    'sort_order' => $legacy->sort_order,
                    'content' => $content,
                    'is_active' => (bool) $legacy->is_active,
                ]
            );
            $block->forceFill([
                'created_at' => $legacy->created_at,
                'updated_at' => $legacy->updated_at,
            ])->saveQuietly();

            if ($block->wasRecentlyCreated) {
                $imported++;
            }

            if ($this->option('assets')) {
                $this->copyAssetsFromPayload($content, $copiedAssets);
            }
        }

        return $imported;
    }

    /**
     * @param  array<int, int>  $postMap
     * @param  array<int, int>  $categoryMap
     */
    private function importCategoryAssignments(string $source, array $postMap, array $categoryMap): void
    {
        foreach (DB::table("{$source}.post_post_category")->get() as $legacy) {
            if (! isset($postMap[$legacy->post_id], $categoryMap[$legacy->post_category_id])) {
                continue;
            }

            DB::table('post_post_category')->insertOrIgnore([
                'post_id' => $postMap[$legacy->post_id],
                'post_category_id' => $categoryMap[$legacy->post_category_id],
                'created_at' => $legacy->created_at,
                'updated_at' => $legacy->updated_at,
            ]);
        }
    }

    /**
     * @param  array<string, true>  $copiedAssets
     */
    private function importProjects(string $source, int $adminId, array &$copiedAssets): int
    {
        $imported = 0;

        foreach (DB::table("{$source}.projects")->orderBy('id')->get() as $legacy) {
            if (Project::query()->where('legacy_source_id', $legacy->id)->exists()) {
                continue;
            }

            $project = new Project;
            $project->fill([
                'legacy_source_id' => $legacy->id,
                'code' => $this->uniqueProjectCode($legacy->code, $legacy->id),
                'name' => $legacy->name,
                'description' => null,
                'image' => $this->normalizeAssetPath($legacy->image),
                'duration' => $legacy->duration,
                'status' => match ($legacy->status) {
                    'ongoing', 'processing', 'active' => 'active',
                    'completed' => 'completed',
                    'on_hold' => 'on_hold',
                    default => 'planning',
                },
                'is_approved' => (bool) $legacy->is_approved,
                'progress' => min(100, max(0, (int) $legacy->progress)),
                'project_group' => $legacy->project_group,
                'construction_type' => $legacy->construction_type,
                'construction_level' => $legacy->construction_level,
                'investment_type' => $legacy->investment_type,
                'province_id' => $legacy->province_id,
                'ward_id' => $legacy->ward_id,
                'street_address' => $legacy->street_address,
                'start_date' => $legacy->project_date,
                'end_date' => null,
                'budget' => $legacy->total_investment,
                'total_investment' => $legacy->total_investment,
                'disbursed_amount' => $legacy->disbursed_amount,
                'project_date' => $legacy->project_date,
                'manager_id' => $adminId,
            ]);
            $project->forceFill([
                'created_at' => $legacy->created_at,
                'updated_at' => $legacy->updated_at,
            ])->save();
            $imported++;

            if ($this->option('assets')) {
                $this->copyAsset($legacy->image, $copiedAssets);
            }
        }

        return $imported;
    }

    private function extractPrimaryContent(object $legacy, Collection $blocks): string
    {
        $html = $blocks
            ->filter(fn ($block) => $block->type === 'text')
            ->map(function ($block): ?string {
                $content = json_decode((string) $block->content, true);

                return is_array($content) ? ($content['html'] ?? $content['text'] ?? null) : null;
            })
            ->filter()
            ->implode("\n\n");

        return $html ?: ($legacy->summary ?: $legacy->meta_description ?: "<p>{$legacy->title}</p>");
    }

    private function uniquePostSlug(?string $slug, int $legacyId): string
    {
        $slug = Str::slug($slug ?: "noi-dung-{$legacyId}") ?: "noi-dung-{$legacyId}";

        return Post::query()->where('slug', $slug)->exists() ? "{$slug}-cu-{$legacyId}" : $slug;
    }

    private function uniqueCategorySlug(?string $slug, int $legacyId): string
    {
        $slug = Str::slug($slug ?: "danh-muc-{$legacyId}") ?: "danh-muc-{$legacyId}";

        return PostCategory::query()->where('slug', $slug)->exists() ? "{$slug}-cu-{$legacyId}" : $slug;
    }

    private function uniqueProjectCode(string $code, int $legacyId): string
    {
        $code = Str::limit($code, 30, '');

        return Project::query()->where('code', $code)->exists()
            ? Str::limit("{$code}-C{$legacyId}", 30, '')
            : $code;
    }

    private function normalizeAssetPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (preg_match('~/(?:storage/)?uploads/(.+?)(?:\?.*)?$~i', $path, $matches)) {
            return '/uploads/'.ltrim($matches[1], '/');
        }

        return $path;
    }

    /**
     * @param  array<string, true>  $copiedAssets
     */
    private function copyAsset(?string $path, array &$copiedAssets): void
    {
        $normalized = $this->normalizeAssetPath($path);
        if (! $normalized || ! Str::startsWith($normalized, '/uploads/')) {
            return;
        }

        $relative = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, Str::after($normalized, '/uploads/'));
        if (str_contains($relative, '..')) {
            return;
        }

        $source = base_path('kbtechwebcu/storage/app/public/uploads').DIRECTORY_SEPARATOR.$relative;
        $destination = public_path('uploads').DIRECTORY_SEPARATOR.$relative;

        if (! File::isFile($source)) {
            return;
        }

        File::ensureDirectoryExists(dirname($destination));
        if (! File::exists($destination)) {
            File::copy($source, $destination);
        }
        $copiedAssets[$normalized] = true;
    }

    /**
     * @param  array<mixed>  $payload
     * @param  array<string, true>  $copiedAssets
     */
    private function copyAssetsFromPayload(array $payload, array &$copiedAssets): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if (! $json || ! preg_match_all('~(?:https?://[^"\s]+)?/(?:storage/)?uploads/([^"\\s?]+)~i', $json, $matches)) {
            return;
        }

        foreach ($matches[0] as $path) {
            $this->copyAsset($path, $copiedAssets);
        }
    }
}
