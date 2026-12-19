<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('exam_boards', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('exam_board_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('organization', 160)->nullable();
            $table->smallInteger('year')->nullable();
            $table->string('difficulty', 20);
            $table->string('status', 20);
            $table->text('statement');
            $table->text('explanation')->nullable();
            $table->timestamps();

            // Listagens filtram por igualdade e ordenam por id.
            $table->index(['status', 'id']);
            $table->index(['status', 'subject_id', 'id']);
            $table->index(['status', 'exam_board_id', 'id']);
            $table->index(['user_id', 'id']);
            // Cobrem a checagem das FKs ao excluir disciplinas e bancas.
            $table->index('subject_id');
            $table->index('exam_board_id');
        });

        // Busca por trecho do enunciado (ILIKE '%termo%') sem varrer a tabela.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX questions_statement_trgm ON questions USING gin (statement gin_trgm_ops)');

        Schema::create('alternatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->text('text');
            $table->boolean('is_correct')->default(false);

            $table->index(['question_id', 'position']);
        });

        // O banco garante no máximo um gabarito por questão.
        DB::statement('CREATE UNIQUE INDEX alternatives_single_correct ON alternatives (question_id) WHERE is_correct');

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alternative_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_correct');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'question_id', 'id']);
            $table->index(['user_id', 'created_at']);
            $table->index('question_id');
            $table->index('alternative_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('alternatives');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exam_boards');
        Schema::dropIfExists('subjects');
    }
};
