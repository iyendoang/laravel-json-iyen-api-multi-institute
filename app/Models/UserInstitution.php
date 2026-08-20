<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;

   class UserInstitution extends Model
   {
      use HasFactory;

      /**
       * The attributes that are mass assignable.
       *
       * @var array<int, string>
       */
      protected $fillable = [
         'user_id',
         'institution_npsn',
         'is_primary',
      ];
      /**
       * The attributes that should be cast.
       *
       * @var array<string, string>
       */
      protected $casts = [
         'is_primary' => 'boolean',
      ];

      /**
       * Boot the model.
       */
      protected static function booted(): void {
         static::saving(function(UserInstitution $userInstitution) {
            // Jika is_primary true, nonaktifkan yang lain untuk user yang sama
            if($userInstitution->is_primary){
               self::where('user_id', $userInstitution->user_id)
                   ->where('id', '!=', $userInstitution->id)
                   ->update(['is_primary' => false]);
            }
         });
         static::created(function(UserInstitution $userInstitution) {
            // Jika ini institusi pertama user, jadikan primary
            $count = self::where('user_id', $userInstitution->user_id)->count();
            if($count === 1){
               $userInstitution->is_primary = true;
               $userInstitution->save();
            }
         });
      }

      /**
       * Relasi ke User
       */
      public function user() {
         return $this->belongsTo(User::class, 'user_id', 'id');
      }

      /**
       * Relasi ke Institution
       */
      public function institution() {
         return $this->belongsTo(Institution::class, 'institution_npsn', 'npsn');
      }

      /**
       * Scope untuk user tertentu
       */
      public function scopeByUser($query, $userId) {
         return $query->where('user_id', $userId);
      }

      /**
       * Scope untuk institusi tertentu
       */
      public function scopeByInstitution($query, $npsn) {
         return $query->where('institution_npsn', $npsn);
      }

      /**
       * Scope untuk institusi utama
       */
      public function scopePrimary($query) {
         return $query->where('is_primary', true);
      }

      /**
       * Scope untuk institusi non-utama
       */
      public function scopeNonPrimary($query) {
         return $query->where('is_primary', false);
      }

      /**
       * Get primary institution untuk user tertentu
       */
      public static function getPrimaryForUser($userId): ?self {
         return self::where('user_id', $userId)
                    ->where('is_primary', true)
                    ->first();
      }

      /**
       * Get all institutions untuk user tertentu
       */
      public static function getInstitutionsForUser($userId): array {
         return self::where('user_id', $userId)
                    ->pluck('institution_npsn')
                    ->toArray();
      }

      /**
       * Check if institution is primary untuk user
       */
      public static function isPrimary($userId, $npsn): bool {
         return self::where('user_id', $userId)
                    ->where('institution_npsn', $npsn)
                    ->where('is_primary', true)
                    ->exists();
      }

      /**
       * Set primary institution untuk user
       */
      public static function setPrimary($userId, $npsn): void {
         // Nonaktifkan semua primary untuk user ini
         self::where('user_id', $userId)->update(['is_primary' => false]);
         // Aktifkan primary untuk institusi yang dipilih
         self::where('user_id', $userId)
             ->where('institution_npsn', $npsn)
             ->update(['is_primary' => true]);
      }
   }