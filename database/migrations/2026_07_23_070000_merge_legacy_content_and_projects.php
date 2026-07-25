<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_source_id')->nullable()->unique()->after('id');
            $table->string('type', 20)->default('article')->index()->after('author_id');
            $table->string('seo_title')->nullable()->after('content');
            $table->string('meta_keywords')->nullable()->after('seo_title');
            $table->string('meta_description')->nullable()->after('meta_keywords');
            $table->unsignedInteger('reading_time')->nullable()->after('meta_description');
            $table->string('image')->nullable()->after('reading_time');
            $table->string('image_alt')->nullable()->after('image');
            $table->boolean('is_header_hidden')->default(false)->after('image_alt');
            $table->boolean('is_active')->default(true)->index()->after('is_header_hidden');
            $table->string('og_title')->nullable()->after('is_active');
            $table->text('og_description')->nullable()->after('og_title');
            $table->string('og_image')->nullable()->after('og_description');
        });

        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_source_id')->nullable()->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('post_categories')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('post_post_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'post_category_id']);
        });

        Schema::create('post_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_source_id')->nullable()->unique();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50)->index();
            $table->string('title')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->longText('content')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['post_id', 'sort_order']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_source_id')->nullable()->unique()->after('id');
            $table->string('image')->nullable()->after('description');
            $table->string('duration')->nullable()->after('image');
            $table->boolean('is_approved')->default(false)->index()->after('status');
            $table->string('project_group', 50)->nullable()->after('progress');
            $table->string('construction_type')->nullable()->after('project_group');
            $table->string('construction_level')->nullable()->after('construction_type');
            $table->string('investment_type')->nullable()->after('construction_level');
            $table->string('province_id', 50)->nullable()->after('investment_type');
            $table->string('ward_id', 50)->nullable()->after('province_id');
            $table->string('street_address')->nullable()->after('ward_id');
            $table->decimal('total_investment', 18, 2)->default(0)->after('budget');
            $table->decimal('disbursed_amount', 18, 2)->default(0)->after('total_investment');
            $table->date('project_date')->nullable()->after('disbursed_amount');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_blocks');
        Schema::dropIfExists('post_post_category');
        Schema::dropIfExists('post_categories');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn([
                'legacy_source_id',
                'type',
                'seo_title',
                'meta_keywords',
                'meta_description',
                'reading_time',
                'image',
                'image_alt',
                'is_header_hidden',
                'is_active',
                'og_title',
                'og_description',
                'og_image',
            ]);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'legacy_source_id',
                'image',
                'duration',
                'is_approved',
                'project_group',
                'construction_type',
                'construction_level',
                'investment_type',
                'province_id',
                'ward_id',
                'street_address',
                'total_investment',
                'disbursed_amount',
                'project_date',
            ]);
        });
    }
};
