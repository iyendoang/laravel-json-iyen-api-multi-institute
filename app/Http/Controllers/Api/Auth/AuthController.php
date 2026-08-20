<?php

   namespace App\Http\Controllers\Api\Auth;

   use App\Http\Controllers\Controller;
   use App\Http\Requests\Auth\LoginRequest;
   use App\Http\Requests\Auth\RegisterRequest;
   use App\Http\Resources\UserResource;
   use App\Models\AcademicYear;
   use App\Models\JwtBlacklist;
   use App\Models\User;
   use Illuminate\Http\JsonResponse;
   use Illuminate\Support\Facades\Cache;
   use Illuminate\Support\Facades\Hash;
   use Spatie\Permission\PermissionRegistrar;

   class AuthController extends Controller
   {
      /**
       * Durasi cache Redis profile user (dalam detik) - Default: 1 hari
       */
      private const CACHE_TTL = 86400;

      /**
       * Tag cache untuk user
       */
      private const CACHE_TAG = 'users';

      /**
       * Helper untuk membersihkan cache users & spatie
       */
      private function clearUserCache(): void {
         app(PermissionRegistrar::class)->forgetCachedPermissions();
         Cache::store('redis')->tags([self::CACHE_TAG])->flush();
      }

      /**
       * Register user baru
       */
      public function register(RegisterRequest $request): JsonResponse {
         $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
         ]);
         $user->syncRoles(['teacher']);
         $user->load('roles', 'permissions', 'userInstitutions.institution');
         $this->clearUserCache();
         $token = auth('api')->login($user);

         return $this->respondWithToken($token, $user, 'Registrasi berhasil', 201);
      }

      /**
       * Login user & generate JWT Token
       */
      public function login(LoginRequest $request): JsonResponse {
         $credentials = $request->only('email', 'password');
         if(!$token = auth('api')->attempt($credentials)){
            return $this->responseError('Email atau password salah', 401);
         }
         $user = auth('api')->user();
         $user->load('roles', 'permissions', 'userInstitutions.institution');
         // Get context untuk menentukan alur setelah login
         $context = $this->getUserContext($user);

         return $this->respondWithToken($token, $user, 'Login berhasil', 200, $context);
      }

      /**
       * Ambil profil user yang sedang login (dengan Redis Caching)
       */
      public function me(): JsonResponse {
         $userId   = auth('api')->id();
         $cacheKey = "profile:{$userId}";
         // Cek cache Redis
         $cachedData = Cache::store('redis')->tags([self::CACHE_TAG])->get($cacheKey);
         if($cachedData){
            return response()->json($cachedData);
         }
         $user = auth('api')->user();
         // 🔥 1. Set context DULU sebelum load relasi
         $this->resolveContextFromHeader();
         // 🔥 2. Baru load relasi
         $user->load('roles', 'permissions', 'userInstitutions.institution');
         // 🔥 3. Buat response
         $response = $this->responseResource(
            new UserResource($user),
            'Data user berhasil diambil'
         );
         Cache::store('redis')->tags([self::CACHE_TAG])->put($cacheKey, $response->getData(true), self::CACHE_TTL);

         return $response;
      }

      /**
       * Refresh JWT Token
       */
      public function refresh(): JsonResponse {
         $token = auth('api')->refresh();
         $user  = auth('api')->user();
         $user->load('roles', 'permissions', 'userInstitutions.institution');

         return $this->respondWithToken($token, $user, 'Token berhasil diperbarui');
      }

      /**
       * Logout user & masukkan token ke Redis Blacklist
       */
      public function logout(): JsonResponse {
         try {
            $token = auth('api')->getToken();
            if($token){
               $tokenString = $token->get();
               $tokenHash   = hash('sha256', $tokenString);
               $ttlMinutes  = (int) config('jwt.ttl', 60);
               $ttlSeconds  = $ttlMinutes*60;
               $blacklistCacheKey = "jwt:blacklist:{$tokenHash}";
               Cache::store('redis')->put($blacklistCacheKey, true, $ttlSeconds);
               $exists = JwtBlacklist::where('token_hash', $tokenHash)->exists();
               if(!$exists){
                  JwtBlacklist::create([
                     'token_hash' => $tokenHash,
                     'expires_at' => now()->addMinutes($ttlMinutes),
                  ]);
               }
            }
            if($userId = auth('api')->id()){
               Cache::store('redis')->tags([self::CACHE_TAG])->forget("profile:{$userId}");
            }
            auth('api')->logout();

            return $this->responseSuccess('Logout berhasil');
         } catch(\Exception $e) {
            return $this->responseSuccess('Logout berhasil');
         }
      }

      /**
       * Resolve context dari header untuk user resource
       */
      private function resolveContextFromHeader(): void {
         $user = auth('api')->user();
         // Super-admin: tidak perlu context
         if($user->hasRole('super-admin')){
            sidoel_set_context(NULL, NULL);

            return;
         }
         $request = request();
         // Decrypt institution dari header
         $npsn          = NULL;
         $encryptedNpsn = $request->header('X-Institution');
         if($encryptedNpsn){
            $npsn = sidoel_decrypt($encryptedNpsn);
            if($npsn && !$user->hasInstitution($npsn)){
               $npsn = NULL;
            }
         }
         // Fallback ke primary institution
         if(!$npsn){
            $primary = $user
               ->userInstitutions()
               ->where('is_primary', true)
               ->first();
            if($primary){
               $npsn = $primary->institution_npsn;
            }
         }
         // Decrypt academic year dari header
         $academicYearId  = NULL;
         $encryptedYearId = $request->header('X-Academic-Year');
         if($encryptedYearId){
            $academicYearId = sidoel_decrypt($encryptedYearId);
         }
         // Fallback ke active year
         if(!$academicYearId){
            $activeYear = AcademicYear::where('active', true)->first();
            if($activeYear){
               $academicYearId = $activeYear->id;
            }
         }
         sidoel_set_context($npsn, $academicYearId);
      }

      /**
       * Get user context untuk menentukan alur setelah login
       */
      private function getUserContext(User $user): array {
         $isSuperAdmin = $user->hasRole('super-admin');
         // Super-admin: tidak perlu pilih lembaga
         if($isSuperAdmin){
            return [
               'need_select_context' => false,
               'is_super_admin'      => true,
               'institution_count'   => 0,
            ];
         }
         $institutionCount = $user->userInstitutions()->count();
         // Get active academic year
         $activeAcademicYear = AcademicYear::where('active', true)->first();
         // Jika 0 lembaga
         if($institutionCount === 0){
            return [
               'need_select_context' => false,
               'is_super_admin'      => false,
               'institution_count'   => 0,
               'message'             => 'Anda belum memiliki lembaga. Hubungi administrator.',
            ];
         }
         // Jika hanya 1 lembaga, auto set
         if($institutionCount === 1){
            $institution = $user->userInstitutions()->with('institution')->first();

            return [
               'need_select_context'   => false,
               'is_super_admin'        => false,
               'institution_count'     => 1,
               'default_institution'   => [
                  'npsn' => $institution->institution_npsn,
                  'name' => $institution->institution?->name,
                  'logo' => $institution->institution?->logo_url,
               ],
               'default_academic_year' => $activeAcademicYear ? [
                  'id'   => $activeAcademicYear->id,
                  'name' => $activeAcademicYear->name,
                  'code' => $activeAcademicYear->code,
               ] : NULL,
            ];
         }

         // Jika > 1 lembaga, perlu pilih
         return [
            'need_select_context' => true,
            'is_super_admin'      => false,
            'institution_count'   => $institutionCount,
            'academic_years'      => AcademicYear::orderBy('code')->get()->map(function($year) {
               return [
                  'id'     => $year->id,
                  'name'   => $year->name,
                  'code'   => $year->code,
                  'active' => $year->active,
               ];
            }),
         ];
      }

      /**
       * Helper response berstandar dengan metadata token
       */
      private function respondWithToken(
         string $token,
         User $user,
         string $message,
         int $code = 200,
         ?array $context = NULL
      ): JsonResponse {
         $data = [
            'user'         => new UserResource($user),
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api')->factory()->getTTL()*60,
         ];
         // Tambahkan context jika ada
         if($context){
            $data['context'] = $context;
         }

         return $this->responseSuccess($message, $data, $code);
      }
   }