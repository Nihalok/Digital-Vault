<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('fileName');
            $table->string('fileUrl')->nullable();
            $table->string('publicId')->nullable();
            $table->string('fileType')->nullable();
            $table->string('fileSize')->nullable();
            $table->boolean('isFolder')->default(false);
            $table->string('parentId')->default('root');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
