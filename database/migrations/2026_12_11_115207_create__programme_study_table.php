<?php

use App\Models\Programme;
use App\Models\Study;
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
        Schema::create('programme_study', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Programme::class)->constrained();
            $table->foreignIdFor(Study::class)->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('_programme_study');
    }
};
