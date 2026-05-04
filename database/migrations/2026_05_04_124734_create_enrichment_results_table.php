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
        Schema::create('enrichment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrichment_request_id')->constrained()->cascadeOnDelete();
            $table->string('company_name')->nullable();
            $table->json('company_matches')->nullable();
            $table->json('source_links')->nullable();
            $table->json('source_status')->nullable();
            $table->integer('confidence_score')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrichment_results');
    }
};
