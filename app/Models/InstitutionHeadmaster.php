<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;
   use Illuminate\Database\Eloquent\SoftDeletes;

   class InstitutionHeadmaster extends Model
   {
      use HasFactory;
      use SoftDeletes;

      protected $fillable = [
         'institution_npsn',
         'academic_year_id',
         'name',
         'nip',
         'signature',
      ];
      protected $appends = [
         'signature_url',
      ];

      /**
       * Relasi ke Institution
       */
      public function institution() {
         return $this->belongsTo(Institution::class, 'institution_npsn', 'npsn');
      }

      /**
       * Relasi ke AcademicYear
       */
      public function academicYear() {
         return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'id');
      }

      /**
       * Scope untuk tahun akademik tertentu
       */
      public function scopeByAcademicYear($query, $academicYearId) {
         return $query->where('academic_year_id', $academicYearId);
      }

      /**
       * Scope untuk institusi tertentu
       */
      public function scopeByInstitution($query, $npsn) {
         return $query->where('institution_npsn', $npsn);
      }

      /**
       * Scope untuk pencarian
       */
      public function scopeSearch($query, $search) {
         return $query->where(function($q) use ($search) {
            $q
               ->where('name', 'like', "%{$search}%")
               ->orWhere('nip', 'like', "%{$search}%");
         });
      }

      /**
       * Get signature URL attribute.
       */
      public function getSignatureUrlAttribute(): ?string {
         if(!$this->signature){
            return NULL;
         }
         if(filter_var($this->signature, FILTER_VALIDATE_URL)){
            return $this->signature;
         }

         return asset('storage/' . $this->signature);
      }

      /**
       * Get headmaster untuk institusi dan tahun akademik tertentu
       */
      public static function getByInstitutionAndYear($institutionNpsn, $academicYearId): ?self {
         return self::where('institution_npsn', $institutionNpsn)
                    ->where('academic_year_id', $academicYearId)
                    ->first();
      }
   }