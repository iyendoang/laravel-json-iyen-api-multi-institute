<?php

   use Illuminate\Database\Migrations\Migration;
   use Illuminate\Database\Schema\Blueprint;
   use Illuminate\Support\Facades\Schema;

   return new class extends Migration {
      /**
       * Run the migrations.
       */
      public function up(): void {
         Schema::create('institutions', function(Blueprint $table) {
            $table->string('npsn', 10)->primary()->comment('Nomor Pokok Sekolah Nasional');
            $table->string('nsm', 12)->nullable()->unique()->comment('Nomor Statistik Madrasah (khusus madrasah)');
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('logo', 255)->nullable()->comment('Path logo institusi');
            $table->foreignId('institution_level_id')->constrained('institution_levels')->onDelete('restrict');
            $table->enum('status', ['negeri', 'swasta'])->default('negeri');
            $table->string('address', 255)->nullable();
            $table->string('village', 100)->nullable()->comment('Kelurahan/Desa');
            $table->string('sub_district', 100)->nullable()->comment('Kecamatan');
            $table->string('district', 100)->nullable()->comment('Kabupaten/Kota');
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            // Indexes
            $table->index('name');
            $table->index('status');
            $table->index('is_active');
            $table->index(['institution_level_id', 'status']);
            $table->index(['district', 'status']);
         });
      }

      /**
       * Reverse the migrations.
       */
      public function down(): void {
         Schema::dropIfExists('institutions');
      }
   };