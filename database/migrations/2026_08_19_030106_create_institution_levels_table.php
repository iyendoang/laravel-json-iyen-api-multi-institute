<?php

   use Illuminate\Database\Migrations\Migration;
   use Illuminate\Database\Schema\Blueprint;
   use Illuminate\Support\Facades\Schema;

   return new class extends Migration {
      /**
       * Run the migrations.
       */
      public function up(): void {
         Schema::create('institution_levels', function(Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('SD, SMP, SMA, SMK, MI, MTs, MA, dll');
            $table->string('name', 100);
            $table
               ->enum('ministry', ['kemendikbud', 'kemenag'])
               ->default('kemendikbud')
               ->comment('Kementerian yang menaungi');
            $table->timestamps();
         });
      }

      /**
       * Reverse the migrations.
       */
      public function down(): void {
         Schema::dropIfExists('institution_levels');
      }
   };