<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rag_text_uploads', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('filename');
            $table->integer('version');
            $table->char('checksum', 64);
            $table->integer('size_bytes');
            $table->timestamps();
            $table->unique(['user_id', 'filename', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rag_text_uploads');
    }
};
