<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon', 8)->default('✨');
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('type', 10);                       // putra | putri | campur
            $table->string('address');
            $table->string('city');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('price');                 // per bulan
            $table->string('room_size', 20)->nullable();      // mis. 3x4
            $table->unsignedTinyInteger('max_occupants')->default(1);   // 1 = sendiri, 2 = bisa berdua (sharing)
            $table->unsignedInteger('extra_person_fee')->default(0);    // tambahan per bulan jika berdua
            $table->unsignedSmallInteger('total_rooms')->default(1);
            $table->unsignedSmallInteger('available_rooms')->default(0);
            $table->unsignedInteger('deposit')->default(0);
            $table->unsignedInteger('electricity_fee')->default(0); // 0 = sudah termasuk
            $table->unsignedInteger('water_fee')->default(0);       // 0 = sudah termasuk
            $table->text('other_costs')->nullable();
            $table->text('rules')->nullable();                // satu aturan per baris
            $table->string('status', 15)->default('pending')->index(); // pending | active | rejected | suspended
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('listing_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('facility_listing', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->primary(['listing_id', 'facility_id']);
        });

        Schema::create('listing_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('contact_clicks')->default(0);
            $table->unique(['listing_id', 'date']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('listing_stats');
        Schema::dropIfExists('facility_listing');
        Schema::dropIfExists('listing_photos');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('facilities');
    }
};
