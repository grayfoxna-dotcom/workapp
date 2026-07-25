<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sticky_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('content')->nullable();
            $table->enum('color', ['yellow', 'rose', 'blue', 'green', 'violet'])->default('yellow');
            $table->timestamp('remind_at')->nullable()->index();
            $table->enum('reminder_status', ['pending', 'snoozed', 'completed', 'dismissed'])
                ->default('pending')
                ->index();
            $table->text('result')->nullable();
            $table->boolean('pinned_desktop')->default(false)->index();
            $table->integer('position_x')->nullable();
            $table->integer('position_y')->nullable();
            $table->unsignedSmallInteger('window_width')->default(320);
            $table->unsignedSmallInteger('window_height')->default(270);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'pinned_desktop']);
            $table->index(['user_id', 'reminder_status', 'remind_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sticky_notes');
    }
};
