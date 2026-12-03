<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a thread is a first comment (parent_id null) plus its replies, one level deep; who started it decides who sees it
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->string('author', 10);
            $table->string('author_name', 80)->nullable();
            $table->text('body');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'parent_id']);
        });

        Schema::table('sites', fn (Blueprint $table) => $table->boolean('comments_enabled')->default(false));
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('comments_enabled'));
        Schema::dropIfExists('comments');
    }
};
