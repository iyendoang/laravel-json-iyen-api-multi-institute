<?php

   namespace App\Http\Resources;

   use Illuminate\Http\Request;
   use Illuminate\Http\Resources\Json\JsonResource;

   class InstitutionResource extends JsonResource
   {
      /**
       * Transform the resource into an array.
       */
      public function toArray(Request $request): array {
         return [
            'npsn'                 => $this->npsn,
            'nsm'                  => $this->nsm,
            'name'                 => $this->name,
            'slug'                 => $this->slug,
            'logo'                 => $this->logo
               ? (filter_var($this->logo, FILTER_VALIDATE_URL)
                  ? $this->logo
                  : asset('storage/' . $this->logo))
               : NULL,
            'institution_level_id' => $this->institution_level_id,
            'institution_level'    => new InstitutionLevelResource($this->whenLoaded('institutionLevel')),
            'status'               => $this->status,
            'status_label'         => $this->status_label,
            'address'              => $this->address,
            'village'              => $this->village,
            'sub_district'         => $this->sub_district,
            'district'             => $this->district,
            'province'             => $this->province,
            'postal_code'          => $this->postal_code,
            'full_address'         => $this->full_address,
            'short_address'        => $this->short_address,
            'phone'                => $this->phone,
            'email'                => $this->email,
            'website'              => $this->website,
            'is_active'            => $this->is_active,
            'is_madrasah'          => $this->isMadrasah(),
            'identifier'           => $this->identifier,
            'headmasters'          => InstitutionHeadmasterResource::collection($this->whenLoaded('headmasters')),
            'created_at'           => $this->created_at?->toISOString(),
            'updated_at'           => $this->updated_at?->toISOString(),
            'deleted_at'           => $this->deleted_at?->toISOString(),
         ];
      }
   }