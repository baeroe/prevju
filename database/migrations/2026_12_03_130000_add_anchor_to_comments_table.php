<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // first comments only: the page that was open and, for a marked place, the element it points at
        Schema::table('comments', function (Blueprint $table) {
            $table->string('page', 1024)->nullable();
            $table->json('anchor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn(['page', 'anchor']);
        });
    }
};
