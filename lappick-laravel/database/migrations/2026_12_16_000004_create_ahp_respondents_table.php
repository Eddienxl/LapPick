<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ahp_respondents', function (Blueprint $table) {
            $table->id();
            $table->string('persona_slug', 32)->index();
            $table->string('respondent_code', 32)->unique();
            $table->string('label_id', 160);
            $table->string('label_en', 160)->nullable();
            $table->text('context_id')->nullable();
            $table->json('saaty_scores');
            $table->json('pairwise_matrix');
            $table->json('weights');
            $table->double('lambda_max')->default(9.0);
            $table->double('ci')->default(0.0);
            $table->double('cr')->default(0.0);
            $table->boolean('is_consistent')->default(true);
            $table->string('data_status', 32)->default('prototype_sample');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahp_respondents');
    }
};
