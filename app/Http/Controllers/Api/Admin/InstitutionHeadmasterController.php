<?php

   namespace App\Http\Controllers\Api\Admin;

   use App\Http\Controllers\Controller;
   use App\Http\Requests\InstitutionHeadmaster\StoreInstitutionHeadmasterRequest;
   use App\Http\Requests\InstitutionHeadmaster\UpdateInstitutionHeadmasterRequest;
   use App\Http\Resources\InstitutionHeadmasterResource;
   use App\Models\InstitutionHeadmaster;
   use Illuminate\Database\QueryException;
   use Illuminate\Http\JsonResponse;
   use Illuminate\Support\Facades\DB;
   use Illuminate\Support\Facades\Storage;
   use Spatie\QueryBuilder\QueryBuilder;
   use Spatie\QueryBuilder\AllowedFilter;

   class InstitutionHeadmasterController extends Controller
   {
      /**
       * Helper untuk filter kepala sekolah berdasarkan role user
       */
      private function scopeHeadmastersByUserRole($query)
      {
         $user = auth('api')->user();

         // Super-admin: tampilkan semua
         if ($user->hasRole('super-admin')) {
            return $query;
         }

         // 🔥 Gunakan context dari middleware (sudah di-set dari header)
         $npsn = sidoel_active_institution();

         // Jika ada context, hanya tampilkan kepala sekolah dari institusi tersebut
         if ($npsn) {
            return $query->where('institution_npsn', $npsn);
         }

         // Fallback: tampilkan semua kepala sekolah dari institusi user
         $institutionNpsns = $user->getInstitutionNpsns();

         if (empty($institutionNpsns)) {
            return $query->whereRaw('1 = 0');
         }

         return $query->whereIn('institution_npsn', $institutionNpsns);
      }

      /**
       * Helper untuk cek akses ke headmaster
       */
      private function canAccessHeadmaster(InstitutionHeadmaster $headmaster): bool
      {
         // 🔥 Gunakan helper
         return sidoel_has_institution_access($headmaster->institution_npsn);
      }

      public function index(): JsonResponse {
         if($error = check_permission('view-institution-headmasters', 'Anda tidak memiliki izin untuk melihat daftar kepala sekolah')){
            return $error;
         }

         $perPage = request('per_page', 10);
         $query = QueryBuilder::for(InstitutionHeadmaster::class)
                              ->with('institution', 'academicYear')
                              ->allowedFilters(
                                 AllowedFilter::partial('name'),
                                 AllowedFilter::partial('nip'),
                                 AllowedFilter::exact('institution_npsn'),
                                 AllowedFilter::exact('academic_year_id'),
                                 AllowedFilter::callback('search', function($query, $value) {
                                    $query->search($value);
                                 })
                              )
                              ->allowedSorts('name', 'created_at')
                              ->defaultSort('created_at');

         // Filter berdasarkan user institution
         $query = $this->scopeHeadmastersByUserRole($query);

         if($perPage === 'all' || $perPage === null || $perPage === 'null'){
            $headmasters = $query->get();

            return $this->responseResource(
               InstitutionHeadmasterResource::collection($headmasters),
               'Daftar kepala sekolah berhasil diambil'
            );
         }

         $headmasters = $query->paginate((int) $perPage)->withQueryString();

         return $this->responsePaginate(
            InstitutionHeadmasterResource::collection($headmasters),
            'Daftar kepala sekolah berhasil diambil'
         );
      }

      public function store(StoreInstitutionHeadmasterRequest $request): JsonResponse {
         $data = $request->validated();

         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($data['institution_npsn'])){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }

         // Handle signature upload
         if($request->hasFile('signature')){
            $data['signature'] = $request->file('signature')->store('headmasters/signatures', 'public');
         }

         try {
            $headmaster = InstitutionHeadmaster::create($data);
         } catch(QueryException $e) {
            // Hapus signature yang sudah ter-upload jika terjadi error
            if(isset($data['signature']) && $data['signature']){
               Storage::disk('public')->delete($data['signature']);
            }

            // Cek jika duplicate entry
            if($e->getCode() === '23000'){
               return $this->responseError(
                  'Kepala sekolah untuk tahun akademik ini sudah ada. Silakan edit data yang sudah ada.',
                  422
               );
            }

            return $this->responseError('Gagal membuat kepala sekolah: ' . $e->getMessage(), 500);
         }

         return $this->responseResource(
            new InstitutionHeadmasterResource($headmaster->load('institution', 'academicYear')),
            'Kepala sekolah berhasil dibuat',
            201
         );
      }

      public function show(string $id): JsonResponse {
         if($error = check_permission('view-institution-headmasters', 'Anda tidak memiliki izin untuk melihat detail kepala sekolah')){
            return $error;
         }

         $headmaster = InstitutionHeadmaster::with('institution', 'academicYear')->findOrFail($id);

         // 🔥 Cek akses menggunakan helper
         if(!$this->canAccessHeadmaster($headmaster)){
            return $this->responseError('Anda tidak memiliki akses ke data ini', 403);
         }

         return $this->responseResource(
            new InstitutionHeadmasterResource($headmaster),
            'Detail kepala sekolah berhasil diambil'
         );
      }

      public function update(UpdateInstitutionHeadmasterRequest $request, string $id): JsonResponse {
         $headmaster = InstitutionHeadmaster::findOrFail($id);

         // 🔥 Cek akses menggunakan helper
         if(!$this->canAccessHeadmaster($headmaster)){
            return $this->responseError('Anda tidak memiliki akses ke data ini', 403);
         }

         $data = $request->validated();

         // Handle signature upload
         if($request->hasFile('signature')){
            if($headmaster->signature && !filter_var($headmaster->signature, FILTER_VALIDATE_URL)){
               Storage::disk('public')->delete($headmaster->signature);
            }
            $data['signature'] = $request->file('signature')->store('headmasters/signatures', 'public');
         }
         else if($request->has('remove_signature') && $request->boolean('remove_signature')){
            if($headmaster->signature && !filter_var($headmaster->signature, FILTER_VALIDATE_URL)){
               Storage::disk('public')->delete($headmaster->signature);
            }
            $data['signature'] = null;
         }

         unset($data['remove_signature']);

         try {
            $headmaster->update($data);
         } catch(QueryException $e) {
            if(isset($data['signature']) && $data['signature'] && $request->hasFile('signature')){
               Storage::disk('public')->delete($data['signature']);
            }

            return $this->responseError('Gagal memperbarui kepala sekolah: ' . $e->getMessage(), 500);
         }

         return $this->responseResource(
            new InstitutionHeadmasterResource($headmaster->load('institution', 'academicYear')),
            'Kepala sekolah berhasil diperbarui'
         );
      }

      public function destroy(string $id): JsonResponse {
         if($error = check_permission('delete-institution-headmasters', 'Anda tidak memiliki izin untuk menghapus kepala sekolah')){
            return $error;
         }

         $headmaster = InstitutionHeadmaster::findOrFail($id);

         // 🔥 Cek akses menggunakan helper
         if(!$this->canAccessHeadmaster($headmaster)){
            return $this->responseError('Anda tidak memiliki akses ke data ini', 403);
         }

         if($headmaster->signature && !filter_var($headmaster->signature, FILTER_VALIDATE_URL)){
            Storage::disk('public')->delete($headmaster->signature);
         }

         $headmaster->delete();

         return $this->responseSuccess('Kepala sekolah berhasil dihapus');
      }

      /**
       * Get headmaster untuk institusi dan tahun akademik
       */
      public function getByInstitutionAndYear(string $npsn, string $academicYearId): JsonResponse {
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }

         $headmaster = InstitutionHeadmaster::getByInstitutionAndYear($npsn, $academicYearId);

         if(!$headmaster){
            return $this->responseError('Kepala sekolah tidak ditemukan', 404);
         }

         return $this->responseResource(
            new InstitutionHeadmasterResource($headmaster->load('institution', 'academicYear')),
            'Kepala sekolah berhasil diambil'
         );
      }
   }