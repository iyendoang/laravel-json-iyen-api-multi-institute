<?php

   namespace App\Http\Resources;

   use Illuminate\Http\Request;
   use Illuminate\Http\Resources\Json\JsonResource;

   class UserInstitutionResource extends JsonResource
   {
      public function toArray(Request $request): array {
         return [
            'id'               => $this->id,
            'user_id'          => $this->user_id,
            'user'             => new UserResource($this->whenLoaded('user')),
            'institution_npsn' => $this->institution_npsn,
            'institution'      => new InstitutionResource($this->whenLoaded('institution')),
            'is_primary'       => $this->is_primary,
            'created_at'       => $this->created_at?->toISOString(),
            'updated_at'       => $this->updated_at?->toISOString(),
         ];
      }
   }