<?php

   namespace App\Http\Controllers\Api\Admin;

   use App\Http\Controllers\Controller;
   use App\Http\Requests\InstitutionLevel\StoreInstitutionLevelRequest;
   use App\Http\Requests\InstitutionLevel\UpdateInstitutionLevelRequest;
   use App\Http\Resources\InstitutionLevelResource;
   use App\Models\InstitutionLevel;
   use Illuminate\Http\JsonResponse;
   use Spatie\QueryBuilder\QueryBuilder;
   use Spatie\QueryBuilder\AllowedFilter;

   class InstitutionLevelController extends Controller
   {
      public function index(): JsonResponse {
         if($error = check_permission('view-institution-levels', 'Anda tidak memiliki izin untuk melihat daftar jenjang lembaga')){
            return $error;
         }
         $perPage = request('per_page', 10);
         if($perPage === 'all' || $perPage === NULL || $perPage === 'null'){
            $institutionLevels = QueryBuilder::for(InstitutionLevel::class)
                                             ->allowedFilters(
                                                AllowedFilter::partial('code'),
                                                AllowedFilter::partial('name'),
                                                AllowedFilter::exact('ministry'),
                                             )
                                             ->allowedSorts('code', 'name', 'ministry', 'created_at')
                                             ->defaultSort('code')
                                             ->get();

            return $this->responseResource(
               InstitutionLevelResource::collection($institutionLevels),
               'Daftar jenjang lembaga berhasil diambil'
            );
         }
         $institutionLevels = QueryBuilder::for(InstitutionLevel::class)
                                          ->allowedFilters(
                                             AllowedFilter::partial('code'),
                                             AllowedFilter::partial('name'),
                                             AllowedFilter::exact('ministry'),
                                          )
                                          ->allowedSorts('code', 'name', 'ministry', 'created_at')
                                          ->defaultSort('code')
                                          ->paginate((int) $perPage)
                                          ->withQueryString();

         return $this->responsePaginate(
            InstitutionLevelResource::collection($institutionLevels),
            'Daftar jenjang lembaga berhasil diambil'
         );
      }

      public function store(StoreInstitutionLevelRequest $request): JsonResponse {
         if($error = check_permission('create-institution-levels', 'Anda tidak memiliki izin untuk membuat jenjang lembaga')){
            return $error;
         }
         $institutionLevel = InstitutionLevel::create($request->validated());

         return $this->responseResource(
            new InstitutionLevelResource($institutionLevel),
            'Jenjang lembaga berhasil dibuat',
            201
         );
      }

      public function show(string $id): JsonResponse {
         if($error = check_permission('view-institution-levels', 'Anda tidak memiliki izin untuk melihat detail jenjang lembaga')){
            return $error;
         }
         $institutionLevel = InstitutionLevel::findOrFail($id);

         return $this->responseResource(
            new InstitutionLevelResource($institutionLevel),
            'Detail jenjang lembaga berhasil diambil'
         );
      }

      public function update(UpdateInstitutionLevelRequest $request, string $id): JsonResponse {
         if($error = check_permission('edit-institution-levels', 'Anda tidak memiliki izin untuk mengubah jenjang lembaga')){
            return $error;
         }
         $institutionLevel = InstitutionLevel::findOrFail($id);
         $institutionLevel->update($request->validated());

         return $this->responseResource(
            new InstitutionLevelResource($institutionLevel),
            'Jenjang lembaga berhasil diperbarui'
         );
      }

      public function destroy(string $id): JsonResponse {
         if($error = check_permission('delete-institution-levels', 'Anda tidak memiliki izin untuk menghapus jenjang lembaga')){
            return $error;
         }
         $institutionLevel = InstitutionLevel::findOrFail($id);
         // Cek apakah ada institusi yang menggunakan level ini
         if($institutionLevel->institutions()->exists()){
            return $this->responseError('Jenjang lembaga tidak dapat dihapus karena masih digunakan oleh institusi', 422);
         }
         $institutionLevel->delete();

         return $this->responseSuccess('Jenjang lembaga berhasil dihapus');
      }

      /**
       * Get all institution levels untuk dropdown/select
       */
      public function all(): JsonResponse {
         $institutionLevels = InstitutionLevel::orderBy('code')->get();

         return $this->responseResource(
            InstitutionLevelResource::collection($institutionLevels),
            'Daftar jenjang lembaga berhasil diambil'
         );
      }
   }