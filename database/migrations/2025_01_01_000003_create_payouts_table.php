<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pencairan dana DP ke pemilik kost (H+1 setelah tanggal check-in), dikurangi komisi KostKita.
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();            // pemilik penerima
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');                                          // yang diterima pemilik
            $table->unsignedInteger('commission')->default(0);                          // komisi KostKita yang dipotong
            $table->date('due_date');                                                   // H+1 setelah check-in
            $table->string('status', 12)->default('scheduled')->index();               // scheduled | paid | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->string('reference', 60)->nullable();                                // no. referensi transfer dari admin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
