<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Concerns\HasUlids;
   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;

   class AcademicYear extends Model
   {
      use HasFactory;
      use HasUlids;

      protected $fillable = [
         'code',
         'name',
         'active',
      ];
      protected $casts = [
         'active' => 'boolean',
      ];

      /**
       * Scope untuk tahun akademik aktif
       */
      public function scopeActive($query) {
         return $query->where('active', true);
      }

      /**
       * Scope untuk tahun akademik tidak aktif
       */
      public function scopeInactive($query) {
         return $query->where('active', false);
      }

      /**
       * Activate tahun akademik ini dan nonaktifkan lainnya
       */
      public function activate(): void {
         self::where('id', '!=', $this->id)->update(['active' => false]);
         $this->update(['active' => true]);
      }

      /**
       * Get tahun akademik aktif
       */
      public static function getActive(): ?self {
         return self::where('active', true)->first();
      }
   }