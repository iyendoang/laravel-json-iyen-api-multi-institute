<?php

   namespace App\Http\Controllers\Api\Admin;

   use App\Http\Controllers\Controller;
   use App\Http\Requests\Institution\StoreInstitutionRequest;
   use App\Http\Requests\Institution\UpdateInstitutionRequest;
   use App\Http\Resources\InstitutionResource;
   use App\Models\Institution;
   use Illuminate\Http\JsonResponse;
   use Illuminate\Support\Facades\Storage;
   use Spatie\QueryBuilder\QueryBuilder;
   use Spatie\QueryBuilder\AllowedFilter;

   class InstitutionController extends Controller
   {
      /**
       * Helper untuk filter institusi berdasarkan role user
       */
      private function scopeInstitutionsByUserRole($query) {
         $user = auth('api')->user();
         // Super-admin: tampilkan semua
         if($user->hasRole('super-admin')){
            return $query;
         }
         // 🔥 Gunakan context dari middleware (sudah di-set dari header)
         $npsn = sidoel_active_institution();
         // Jika ada context, hanya tampilkan institusi tersebut
         if($npsn){
            return $query->where('npsn', $npsn);
         }
         // Fallback: tampilkan semua institusi user
         $institutionNpsns = $user->getInstitutionNpsns();
         if(empty($institutionNpsns)){
            return $query->whereRaw('1 = 0');
         }

         return $query->whereIn('npsn', $institutionNpsns);
      }

      /**
       * Display a listing of the resource.
       */
      public function index(): JsonResponse {
         if($error = check_permission('view-institutions', 'Anda tidak memiliki izin untuk melihat daftar institusi')){
            return $error;
         }
         $perPage = request('per_page', 10);
         $query   = QueryBuilder::for(Institution::class)
                                ->with('institutionLevel')
                                ->allowedFilters(
                                   AllowedFilter::partial('npsn'),
                                   AllowedFilter::partial('nsm'),
                                   AllowedFilter::partial('name'),
                                   AllowedFilter::exact('institution_level_id'),
                                   AllowedFilter::exact('status'),
                                   AllowedFilter::exact('is_active'),
                                   AllowedFilter::partial('district'),
                                   AllowedFilter::partial('province'),
                                   AllowedFilter::callback('search', function($query, $value) {
                                      $query->search($value);
                                   })
                                )
                                ->allowedSorts('npsn', 'name', 'status', 'created_at')
                                ->defaultSort('name');
         // Filter berdasarkan user institution
         $query = $this->scopeInstitutionsByUserRole($query);
         if($perPage === 'all' || $perPage === NULL || $perPage === 'null'){
            $institutions = $query->get();

            return $this->responseResource(
               InstitutionResource::collection($institutions),
               'Daftar institusi berhasil diambil'
            );
         }
         $institutions = $query->paginate((int) $perPage)->withQueryString();

         return $this->responsePaginate(
            InstitutionResource::collection($institutions),
            'Daftar institusi berhasil diambil'
         );
      }

      /**
       * Store a newly created resource in storage.
       */
      public function store(StoreInstitutionRequest $request): JsonResponse {
         if($error = check_permission('create-institutions', 'Anda tidak memiliki izin untuk membuat institusi')){
            return $error;
         }
         $data = $request->validated();
         // Handle logo upload
         if($request->hasFile('logo')){
            $data['logo'] = $request->file('logo')->store('institutions/logos', 'public');
         }
         $institution = Institution::create($data);

         return $this->responseResource(
            new InstitutionResource($institution->load('institutionLevel')),
            'Institusi berhasil dibuat',
            201
         );
      }

      /**
       * Display the specified resource.
       */
      public function show(string $npsn): JsonResponse {
         if($error = check_permission('view-institutions', 'Anda tidak memiliki izin untuk melihat detail institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution = Institution::with('institutionLevel', 'headmasters.academicYear')
                                   ->findOrFail($npsn);

         return $this->responseResource(
            new InstitutionResource($institution),
            'Detail institusi berhasil diambil'
         );
      }

      /**
       * Update the specified resource in storage.
       */
      public function update(UpdateInstitutionRequest $request, string $npsn): JsonResponse {
         if($error = check_permission('edit-institutions', 'Anda tidak memiliki izin untuk mengubah institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution = Institution::findOrFail($npsn);
         $data        = $request->validated();
         // Handle logo upload
         if($request->hasFile('logo')){
            if($institution->logo && !filter_var($institution->logo, FILTER_VALIDATE_URL)){
               Storage::disk('public')->delete($institution->logo);
            }
            $data['logo'] = $request->file('logo')->store('institutions/logos', 'public');
         }
         else if($request->has('remove_logo') && $request->boolean('remove_logo')){
            if($institution->logo && !filter_var($institution->logo, FILTER_VALIDATE_URL)){
               Storage::disk('public')->delete($institution->logo);
            }
            $data['logo'] = NULL;
         }
         unset($data['remove_logo']);
         $institution->update($data);

         return $this->responseResource(
            new InstitutionResource($institution->load('institutionLevel')),
            'Institusi berhasil diperbarui'
         );
      }

      /**
       * Toggle status aktif/nonaktif institusi.
       */
      public function toggleActive(string $npsn): JsonResponse {
         if($error = check_permission('toggle-active-institutions', 'Anda tidak memiliki izin untuk mengubah status institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution            = Institution::findOrFail($npsn);
         $institution->is_active = !$institution->is_active;
         $institution->save();
         $statusText = $institution->is_active ? 'diaktifkan' : 'dinonaktifkan';

         return $this->responseResource(
            new InstitutionResource($institution->load('institutionLevel')),
            "Institusi berhasil {$statusText}"
         );
      }

      /**
       * Activate institusi.
       */
      public function activate(string $npsn): JsonResponse {
         if($error = check_permission('toggle-active-institutions', 'Anda tidak memiliki izin untuk mengaktifkan institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution            = Institution::findOrFail($npsn);
         $institution->is_active = true;
         $institution->save();

         return $this->responseResource(
            new InstitutionResource($institution->load('institutionLevel')),
            'Institusi berhasil diaktifkan'
         );
      }

      /**
       * Deactivate institusi.
       */
      public function deactivate(string $npsn): JsonResponse {
         if($error = check_permission('toggle-active-institutions', 'Anda tidak memiliki izin untuk menonaktifkan institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution            = Institution::findOrFail($npsn);
         $institution->is_active = false;
         $institution->save();

         return $this->responseResource(
            new InstitutionResource($institution->load('institutionLevel')),
            'Institusi berhasil dinonaktifkan'
         );
      }

      /**
       * Remove the specified resource from storage.
       */
      public function destroy(string $npsn): JsonResponse {
         if($error = check_permission('delete-institutions', 'Anda tidak memiliki izin untuk menghapus institusi')){
            return $error;
         }
         // 🔥 Cek akses menggunakan helper
         if(!sidoel_has_institution_access($npsn)){
            return $this->responseError('Anda tidak memiliki akses ke institusi ini', 403);
         }
         $institution = Institution::findOrFail($npsn);
         if($institution->students()->exists()){
            return $this->responseError('Institusi tidak dapat dihapus karena masih memiliki data siswa', 422);
         }
         if($institution->logo && !filter_var($institution->logo, FILTER_VALIDATE_URL)){
            Storage::disk('public')->delete($institution->logo);
         }
         $institution->delete();

         return $this->responseSuccess('Institusi berhasil dihapus');
      }

      /**
       * Get all institutions untuk dropdown/select
       */
      public function all(): JsonResponse {
         $user  = auth('api')->user();
         $query = Institution::active()->with('institutionLevel');
         if(!$user->hasRole('super-admin')){
            $npsn = sidoel_active_institution();
            if($npsn){
               // 🔥 Hanya tampilkan institusi aktif dari context
               $institutions = $query->where('npsn', $npsn)->get();
            }
            else {
               $institutionNpsns = $user->getInstitutionNpsns();
               $institutions     = empty($institutionNpsns)
                  ? collect([])
                  : $query->whereIn('npsn', $institutionNpsns)->orderBy('name')->get();
            }
         }
         else {
            $institutions = $query->orderBy('name')->get();
         }

         return $this->responseResource(
            InstitutionResource::collection($institutions),
            'Daftar institusi berhasil diambil'
         );
      }

      /**
       * Get institutions by level untuk dropdown/select
       */
      public function byLevel(string $levelId): JsonResponse {
         $user  = auth('api')->user();
         $query = Institution::active()->where('institution_level_id', $levelId);
         if(!$user->hasRole('super-admin')){
            $npsn = sidoel_active_institution();
            if($npsn){
               $institutions = $query
                  ->where('npsn', $npsn)
                  ->get(['npsn', 'name', 'institution_level_id', 'status']);
            }
            else {
               $institutionNpsns = $user->getInstitutionNpsns();
               $institutions     = empty($institutionNpsns)
                  ? collect([])
                  : $query
                     ->whereIn('npsn', $institutionNpsns)
                     ->orderBy('name')
                     ->get(['npsn', 'name', 'institution_level_id', 'status']);
            }
         }
         else {
            $institutions = $query
               ->orderBy('name')
               ->get(['npsn', 'name', 'institution_level_id', 'status']);
         }

         return $this->responseResource(
            InstitutionResource::collection($institutions),
            'Daftar institusi berhasil diambil'
         );
      }

      /**
       * Get active institutions count
       */
      public function count(): JsonResponse {
         $user  = auth('api')->user();
         $query = Institution::active();
         if(!$user->hasRole('super-admin')){
            $npsn = sidoel_active_institution();
            if($npsn){
               $count = $query->where('npsn', $npsn)->count();
            }
            else {
               $institutionNpsns = $user->getInstitutionNpsns();
               $count            = empty($institutionNpsns)
                  ? 0
                  : $query->whereIn('npsn', $institutionNpsns)->count();
            }
         }
         else {
            $count = $query->count();
         }

         return $this->responseSuccess('Jumlah institusi aktif berhasil diambil', [
            'count' => $count,
         ]);
      }
   }