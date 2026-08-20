<?php

   use Illuminate\Database\Migrations\Migration;
   use Illuminate\Database\Schema\Blueprint;
   use Illuminate\Support\Facades\Schema;

   return new class extends Migration {
      /**
       * Run the migrations.
       */
      public function up(): void {
         Schema::create('user_institutions', function(Blueprint $table) {
            $table->id();
            $table->ulid('user_id')->comment('ID user (ULID)');
            $table
               ->foreign('user_id')
               ->references('id')
               ->on('users')
               ->onDelete('cascade');
            $table->string('institution_npsn', 8)->comment('NPSN institusi');
            $table
               ->foreign('institution_npsn')
               ->references('npsn')
               ->on('institutions')
               ->onDelete('cascade');
            $table->boolean('is_primary')->default(false)->comment('Institusi utama untuk user');
            $table->timestamps();
            // Unique constraint: satu user hanya bisa terdaftar sekali per institusi
            $table->unique(['user_id', 'institution_npsn'], 'unique_user_institution');
            // Indexes
            $table->index('user_id');
            $table->index('institution_npsn');
            $table->index('is_primary');
         });
      }

      /**
       * Reverse the migrations.
       */
      public function down(): void {
         Schema::dropIfExists('user_institutions');
      }
   };