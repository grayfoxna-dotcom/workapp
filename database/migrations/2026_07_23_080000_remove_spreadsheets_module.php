<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('spreadsheets');

        $permissionIds = DB::table('permissions')
            ->whereIn('key', ['sheets.view', 'sheets.create', 'sheets.manage'])
            ->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }

    public function down(): void
    {
        Schema::create('spreadsheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('description')->nullable();
            $table->json('data')->nullable();
            $table->boolean('is_shared')->default(false)->index();
            $table->timestamps();
            $table->index(['owner_id', 'updated_at']);
        });
    }
};
