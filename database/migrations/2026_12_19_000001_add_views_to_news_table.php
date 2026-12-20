<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('news', 'views')) {
            Schema::table('news', function (Blueprint $table) {
                $table->unsignedBigInteger('views')->default(0)->after('allow_comment');
                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('views');
        });
    }
};
