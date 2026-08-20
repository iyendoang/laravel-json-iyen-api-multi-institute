<?php

   namespace App\Http\Resources;

   use App\Models\AcademicYear;
   use Illuminate\Http\Request;
   use Illuminate\Http\Resources\Json\JsonResource;

   class UserResource extends JsonResource
   {
      public function toArray(Request $request): array {
         return [
            'id'                       => $this->id,
            'name'                     => $this->name,
            'email'                    => $this->email,
            'avatar'                   => $this->avatar
               ? (filter_var($this->avatar, FILTER_VALIDATE_URL)
                  ? $this->avatar
                  : asset('storage/' . $this->avatar))
               : NULL,
            'phone'                    => $this->phone,
            'bio'                      => $this->bio,
            'address'                  => $this->address,
            'city'                     => $this->city,
            'country'                  => $this->country,
            'postal_code'              => $this->postal_code,
            'email_verified_at'        => $this->email_verified_at?->toISOString(),
            'role'                     => $this->whenLoaded('roles', function() {
               return $this->roles->first()?->name;
            }),
            'permissions'              => $this->whenLoaded('permissions', function() {
               return $this->getAllPermissions()->pluck('name');
            }),
            'institutions'             => $this->whenLoaded('userInstitutions', function() {
               return $this->userInstitutions->map(function($userInstitution) {
                  return [
                     'npsn'         => $userInstitution->institution_npsn,
                     'name'         => $userInstitution->institution?->name,
                     'logo'         => $userInstitution->institution?->logo_url,
                     'status'       => $userInstitution->institution?->status,
                     'status_label' => $userInstitution->institution?->status_label,
                     'is_primary'   => $userInstitution->is_primary,
                  ];
               });
            }),
            'primary_institution_npsn' => $this->whenLoaded('userInstitutions', function() {
               return $this->userInstitutions->where('is_primary', true)->first()?->institution_npsn;
            }),
            // ============================================
            // 🔥 Active Context
            // ============================================
            'active_institution'       => $this->getActiveInstitution(),
            'active_academic_year'     => $this->getActiveAcademicYear(),
            // ============================================
            'created_at'               => $this->created_at?->toISOString(),
            'updated_at'               => $this->updated_at?->toISOString(),
         ];
      }

      /**
       * Get active institution detail
       */
      private function getActiveInstitution(): ?array {
         // Super-admin tidak perlu active institution
         if($this->roles->first()?->name === 'super-admin'){
            return NULL;
         }
         // Cek jika userInstitutions tidak di-load
         if(!$this->relationLoaded('userInstitutions')){
            return NULL;
         }
         // Ambil dari context
         $npsn = sidoel_active_institution();
         // Fallback ke primary institution
         if(!$npsn){
            $primary = $this->userInstitutions
               ->where('is_primary', true)
               ->first();
            if($primary){
               $npsn = $primary->institution_npsn;
            }
         }
         if(!$npsn){
            return NULL;
         }
         $userInstitution = $this->userInstitutions
            ->where('institution_npsn', $npsn)
            ->first();
         if(!$userInstitution){
            return NULL;
         }

         return [
            'npsn'         => $userInstitution->institution_npsn,
            'name'         => $userInstitution->institution?->name,
            'logo'         => $userInstitution->institution?->logo_url,
            'status'       => $userInstitution->institution?->status,
            'status_label' => $userInstitution->institution?->status_label,
            'is_primary'   => $userInstitution->is_primary,
         ];
      }

      /**
       * Get active academic year detail
       */
      private function getActiveAcademicYear(): ?array {
         // Super-admin tidak perlu academic year
         if($this->roles->first()?->name === 'super-admin'){
            return NULL;
         }
         // Ambil dari context
         $academicYearId = sidoel_active_academic_year();
         // Fallback ke active academic year
         if(!$academicYearId){
            $activeYear = AcademicYear::where('active', true)->first();
            if($activeYear){
               $academicYearId = $activeYear->id;
            }
         }
         if(!$academicYearId){
            return NULL;
         }
         $academicYear = AcademicYear::find($academicYearId);
         if(!$academicYear){
            return NULL;
         }

         return [
            'id'     => $academicYear->id,
            'name'   => $academicYear->name,
            'code'   => $academicYear->code,
            'active' => $academicYear->active,
         ];
      }
   }