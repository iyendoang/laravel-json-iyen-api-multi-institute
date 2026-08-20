<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;

   class InstitutionLevel extends Model
   {
      use HasFactory;

      protected $fillable = [
         'code',
         'name',
         'ministry',
      ];

      /**
       * Get the institutions for this level
       */
      public function institutions() {
         return $this->hasMany(Institution::class);
      }

      /**
       * Scope untuk pencarian berdasarkan code atau name
       */
      public function scopeSearch($query, $search) {
         return $query->where(function($q) use ($search) {
            $q
               ->where('code', 'like', "%{$search}%")
               ->orWhere('name', 'like', "%{$search}%");
         });
      }

      /**
       * Scope untuk jenjang di bawah kemendikbud
       */
      public function scopeKemendikbud($query) {
         return $query->where('ministry', 'kemendikbud');
      }

      /**
       * Scope untuk jenjang di bawah kemenag
       */
      public function scopeKemenag($query) {
         return $query->where('ministry', 'kemenag');
      }
   }