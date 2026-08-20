<?php

   use Illuminate\Database\Migrations\Migration;
   use Illuminate\Database\Schema\Blueprint;
   use Illuminate\Support\Facades\Schema;

   return new class extends Migration {
      /**
       * Run the migrations.
       */
      public function up(): void {
         Schema::create('institution_headmasters', function(Blueprint $table) {
            $table->id();
            $table->string('institution_npsn', 10)->comment('NPSN institusi');
            $table
               ->foreign('institution_npsn')
               ->references('npsn')
               ->on('institutions')
               ->onDelete('cascade');
            $table->ulid('academic_year_id')->comment('ID tahun akademik (ULID)');
            $table
               ->foreign('academic_year_id')
               ->references('id')
               ->on('academic_years')
               ->onDelete('cascade');
            $table->string('name', 100);
            $table->string('nip', 30)->nullable();
            $table->string('signature', 255)->nullable()->comment('Path tanda tangan');
            $table->timestamps();
            $table->softDeletes();
            // Unique constraint: satu kepala sekolah per institusi per tahun akademik
            $table->unique(['institution_npsn', 'academic_year_id'], 'unique_headmaster_per_year');
            // Indexes
            $table->index('name');
            $table->index('nip');
         });
      }

      /**
       * Reverse the migrations.
       */
      public function down(): void {
         Schema::dropIfExists('institution_headmasters');
      }
   };