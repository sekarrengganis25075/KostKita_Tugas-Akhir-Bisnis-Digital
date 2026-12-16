<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->timestamp('checked_in_at')->nullable();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('bank_name', 40)->nullable();
            $t->string('bank_account_number', 30)->nullable();
            $t->string('bank_account_name', 100)->nullable();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->string('body', 1000);
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['listing_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['bank_name', 'bank_account_number', 'bank_account_name']));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('checked_in_at'));
    }
};
