<?php

   namespace App\Http\Resources;

   use Illuminate\Http\Request;
   use Illuminate\Http\Resources\Json\JsonResource;

   class InstitutionHeadmasterResource extends JsonResource
   {
      public function toArray(Request $request): array {
         return [
            'id'               => $this->id,
            'institution_npsn' => $this->institution_npsn,
            'institution'      => new InstitutionResource($this->whenLoaded('institution')),
            'academic_year_id' => $this->academic_year_id,
            'academic_year'    => new AcademicYearResource($this->whenLoaded('academicYear')),
            'name'             => $this->name,
            'nip'              => $this->nip,
            'signature'        => $this->signature_url,
            'created_at'       => $this->created_at?->toISOString(),
            'updated_at'       => $this->updated_at?->toISOString(),
            'deleted_at'       => $this->deleted_at?->toISOString(),
         ];
      }
   }