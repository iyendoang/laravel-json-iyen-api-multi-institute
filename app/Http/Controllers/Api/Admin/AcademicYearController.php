<?php

   namespace App\Http\Controllers\Api\Admin;

   use App\Http\Controllers\Controller;
   use App\Http\Requests\AcademicYear\StoreAcademicYearRequest;
   use App\Http\Requests\AcademicYear\UpdateAcademicYearRequest;
   use App\Http\Resources\AcademicYearResource;
   use App\Models\AcademicYear;
   use Illuminate\Http\JsonResponse;
   use Illuminate\Support\Facades\DB;
   use Spatie\QueryBuilder\QueryBuilder;
   use Spatie\QueryBuilder\AllowedFilter;

   class AcademicYearController extends Controller
   {
      public function index(): JsonResponse {
         if($error = check_permission('view-academic-years', 'Anda tidak memiliki izin untuk melihat daftar tahun akademik')){
            return $error;
         }
         $perPage = request('per_page', 10);
         if($perPage === 'all' || $perPage === NULL || $perPage === 'null'){
            $academicYears = QueryBuilder::for(AcademicYear::class)
                                         ->allowedFilters(
                                            AllowedFilter::partial('code'),
                                            AllowedFilter::partial('name'),
                                            AllowedFilter::exact('active'),
                                         )
                                         ->allowedSorts('code', 'name', 'created_at')
                                         ->defaultSort('created_at')
                                         ->get();

            return $this->responseResource(
               AcademicYearResource::collection($academicYears),
               'Daftar tahun akademik berhasil diambil'
            );
         }
         $academicYears = QueryBuilder::for(AcademicYear::class)
                                      ->allowedFilters(
                                         AllowedFilter::partial('code'),
                                         AllowedFilter::partial('name'),
                                         AllowedFilter::exact('active'),
                                      )
                                      ->allowedSorts('code', 'name', 'created_at')
                                      ->defaultSort('created_at')
                                      ->paginate((int) $perPage)
                                      ->withQueryString();

         return $this->responsePaginate(
            AcademicYearResource::collection($academicYears),
            'Daftar tahun akademik berhasil diambil'
         );
      }

      public function store(StoreAcademicYearRequest $request): JsonResponse {
         if($error = check_permission('create-academic-years', 'Anda tidak memiliki izin untuk membuat tahun akademik')){
            return $error;
         }
         try {
            DB::beginTransaction();
            $validated = $request->validated();
            // Jika create dengan active = true, nonaktifkan yang lain
            if(!empty($validated['active']) && $validated['active'] === true){
               AcademicYear::where('active', true)->update(['active' => false]);
            }
            $academicYear = AcademicYear::create($validated);
            DB::commit();

            return $this->responseResource(
               new AcademicYearResource($academicYear),
               'Tahun akademik berhasil dibuat',
               201
            );
         } catch(\Exception $e) {
            DB::rollBack();

            return $this->responseError('Gagal membuat tahun akademik: ' . $e->getMessage(), 500);
         }
      }

      public function show(string $id): JsonResponse {
         if($error = check_permission('view-academic-years', 'Anda tidak memiliki izin untuk melihat detail tahun akademik')){
            return $error;
         }
         $academicYear = AcademicYear::findOrFail($id);

         return $this->responseResource(
            new AcademicYearResource($academicYear),
            'Detail tahun akademik berhasil diambil'
         );
      }

      public function update(UpdateAcademicYearRequest $request, string $id): JsonResponse {
         if($error = check_permission('edit-academic-years', 'Anda tidak memiliki izin untuk mengubah tahun akademik')){
            return $error;
         }
         try {
            DB::beginTransaction();
            $academicYear = AcademicYear::findOrFail($id);
            $validated    = $request->validated();
            // Jika update dengan active = true, nonaktifkan yang lain
            if(!empty($validated['active']) && $validated['active'] === true){
               AcademicYear::where('id', '!=', $academicYear->id)
                           ->where('active', true)
                           ->update(['active' => false]);
            }
            $academicYear->update($validated);
            DB::commit();

            return $this->responseResource(
               new AcademicYearResource($academicYear),
               'Tahun akademik berhasil diperbarui'
            );
         } catch(\Exception $e) {
            DB::rollBack();

            return $this->responseError('Gagal memperbarui tahun akademik: ' . $e->getMessage(), 500);
         }
      }

      public function destroy(string $id): JsonResponse {
         if($error = check_permission('delete-academic-years', 'Anda tidak memiliki izin untuk menghapus tahun akademik')){
            return $error;
         }
         $academicYear = AcademicYear::findOrFail($id);
         // Cegah hapus tahun akademik aktif
         if($academicYear->active){
            return $this->responseError('Tahun akademik aktif tidak dapat dihapus', 422);
         }
         $academicYear->delete();

         return $this->responseSuccess('Tahun akademik berhasil dihapus');
      }

      /**
       * Activate tahun akademik
       */
      public function activate(string $id): JsonResponse {
         if($error = check_permission('edit-academic-years', 'Anda tidak memiliki izin untuk mengaktifkan tahun akademik')){
            return $error;
         }
         try {
            DB::beginTransaction();
            $academicYear = AcademicYear::findOrFail($id);
            $academicYear->activate();
            DB::commit();

            return $this->responseResource(
               new AcademicYearResource($academicYear),
               'Tahun akademik berhasil diaktifkan'
            );
         } catch(\Exception $e) {
            DB::rollBack();

            return $this->responseError('Gagal mengaktifkan tahun akademik: ' . $e->getMessage(), 500);
         }
      }
   }