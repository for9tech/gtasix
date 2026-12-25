<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('title');
            $table->text('original_link')->unique();
            $table->text('ai_summary')->nullable();
            $table->boolean('is_trending')->default(false);
            $table->timestamps();
            $table->index('original_link');
        });
    }
    public function down(): void { Schema::dropIfExists('items'); }
};
