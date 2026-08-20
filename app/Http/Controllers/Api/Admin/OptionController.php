<?php

   namespace App\Http\Controllers\Api\Admin;

   use App\Http\Controllers\Controller;
   use App\Http\Resources\OptionResource;
   use App\Models\AcademicYear;
   use App\Models\Institution;
   use App\Models\InstitutionLevel;
   use App\Models\Permission;
   use App\Models\Role;
   use App\Models\User;
   use Illuminate\Http\JsonResponse;
   use Illuminate\Support\Facades\Cache;

   class OptionController extends Controller
   {
      /**
       * Durasi cache Redis (dalam detik) - Default: 1 hari (86400s)
       */
      private const CACHE_TTL = 86400;

      /**
       * Tag cache utama untuk options dropdown
       */
      private const CACHE_TAG = 'options';

      /**
       * Helper: Filter institutions berdasarkan role user
       */
      private function filterInstitutionsByUserRole($query) {
         $user = auth('api')->user();
         // Super-admin: tampilkan semua
         if($user->hasRole('super-admin')){
            return $query;
         }
         // 🔥 Non-super-admin: gunakan context dari middleware
         $npsn = sidoel_active_institution();
         if($npsn){
            // Hanya tampilkan institusi aktif dari context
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
       * Get permissions untuk dropdown
       */
      public function permissions(): JsonResponse {
         $cacheKey   = 'options:permissions';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'permissions'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $permissions = Permission::orderBy('name')->get();
         $response    = $this->responseSuccess(
            'Daftar permission berhasil diambil',
            OptionResource::collection($permissions)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'permissions'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get roles untuk dropdown
       */
      public function roles(): JsonResponse {
         $cacheKey   = 'options:roles';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'roles'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $roles    = Role::orderBy('name')->get();
         $response = $this->responseSuccess(
            'Daftar role berhasil diambil',
            OptionResource::collection($roles)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'roles'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get users untuk dropdown
       */
      public function users(): JsonResponse {
         $cacheKey   = 'options:users';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'users'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $user  = auth('api')->user();
         $query = User::orderBy('name');
         // 🔥 Super-admin: semua user
         // Non-super-admin: hanya user di institusi yang sama
         if(!$user->hasRole('super-admin')){
            $npsn = sidoel_active_institution();
            if($npsn){
               $query->whereHas('userInstitutions', function($q) use ($npsn) {
                  $q->where('institution_npsn', $npsn);
               });
            }
         }
         $users    = $query->get();
         $response = $this->responseSuccess(
            'Daftar user berhasil diambil',
            OptionResource::collection($users)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'users'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get semua permissions untuk role form (dengan detail)
       */
      public function permissionsAll(): JsonResponse {
         $cacheKey   = 'options:permissions_all';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'permissions'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $permissions = Permission::orderBy('name')->get();
         $response    = $this->responseSuccess(
            'Daftar permission berhasil diambil',
            OptionResource::collection($permissions)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'permissions'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get roles untuk assign ke user
       */
      public function rolesAll(): JsonResponse {
         $cacheKey   = 'options:roles_all';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'roles'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $roles    = Role::orderBy('name')->get();
         $response = $this->responseSuccess(
            'Daftar role berhasil diambil',
            OptionResource::collection($roles)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'roles'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get academic years untuk dropdown
       */
      public function academicYears(): JsonResponse {
         $cacheKey   = 'options:academic_years';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'academic_years'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $academicYears = AcademicYear::orderBy('code')->get();
         $response      = $this->responseSuccess(
            'Daftar tahun akademik berhasil diambil',
            OptionResource::collection($academicYears)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'academic_years'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get institution levels untuk dropdown
       */
      public function institutionLevels(): JsonResponse {
         $cacheKey   = 'options:institution_levels';
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'institution_levels'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $institutionLevels = InstitutionLevel::orderBy('code')->get();
         $response          = $this->responseSuccess(
            'Daftar jenjang lembaga berhasil diambil',
            OptionResource::collection($institutionLevels)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'institution_levels'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get institutions untuk dropdown
       */
      public function institutions(): JsonResponse {
         $user = auth('api')->user();
         // 🔥 Cache key berbeda untuk super-admin dan admin
         $cacheKey = $user->hasRole('super-admin')
            ? 'options:institutions:all'
            : 'options:institutions:' . (sidoel_active_institution() ?? 'user_' . $user->id);
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'institutions'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $query = Institution::active()->orderBy('name');
         // 🔥 Filter berdasarkan role & context
         $query = $this->filterInstitutionsByUserRole($query);
         $institutions = $query->get(['npsn', 'name', 'institution_level_id', 'status']);
         $response     = $this->responseSuccess(
            'Daftar institusi berhasil diambil',
            OptionResource::collection($institutions)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'institutions'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Get institutions by level untuk dropdown
       */
      public function institutionsByLevel(string $levelId): JsonResponse {
         $user = auth('api')->user();
         // 🔥 Cache key berbeda
         $cacheKey = $user->hasRole('super-admin')
            ? "options:institutions_by_level:{$levelId}:all"
            : "options:institutions_by_level:{$levelId}:" . (sidoel_active_institution() ?? 'user_' . $user->id);
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG, 'institutions'])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $query = Institution::active()
                             ->where('institution_level_id', $levelId)
                             ->orderBy('name');
         // 🔥 Filter berdasarkan role & context
         $query = $this->filterInstitutionsByUserRole($query);
         $institutions = $query->get(['npsn', 'name', 'institution_level_id', 'status']);
         $response     = $this->responseSuccess(
            'Daftar institusi berhasil diambil',
            OptionResource::collection($institutions)
         );
         Cache::store('redis')
              ->tags([self::CACHE_TAG, 'institutions'])
              ->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }
   }