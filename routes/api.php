<?php

   use App\Http\Controllers\Api\Admin\AcademicYearController;
   use App\Http\Controllers\Api\Admin\InstitutionController;
   use App\Http\Controllers\Api\Admin\InstitutionHeadmasterController;
   use App\Http\Controllers\Api\Admin\InstitutionLevelController;
   use App\Http\Controllers\Api\Admin\OptionController;
   use App\Http\Controllers\Api\Admin\PermissionController;
   use App\Http\Controllers\Api\Admin\RoleController;
   use App\Http\Controllers\Api\Admin\SettingController;
   use App\Http\Controllers\Api\Admin\UserController;
   use App\Http\Controllers\Api\Auth\AuthController;
   use App\Http\Controllers\Api\ProfileController;
   use App\Http\Middleware\CheckJwtBlacklist;
   use App\Http\Middleware\ResolveActiveContext;
   use Illuminate\Support\Facades\Route;

   Route::prefix('v1')->group(function() {
      // ============================================
      // Public Routes (Tanpa Auth)
      // ============================================
      Route::prefix('auth')->group(function() {
         Route::post('register', [AuthController::class, 'register']);
         Route::post('login', [AuthController::class, 'login']);
      });
      // System settings (public)
      Route::prefix('system')->group(function() {
         Route::get('settings', [SettingController::class, 'index']);
      });
      // ============================================
      // Protected Routes (Auth + JWT Blacklist)
      // ============================================
      Route::middleware(['auth:api', CheckJwtBlacklist::class])->group(function() {
         // ============================================
         // Auth & Profile (Tanpa ResolveContext)
         // ============================================
         Route::prefix('auth')->group(function() {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::get('me', [AuthController::class, 'me']);
         });
         Route::prefix('profile')->group(function() {
            Route::get('/', [ProfileController::class, 'show']);
            Route::put('/', [ProfileController::class, 'update']);
            Route::patch('/', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'updatePassword']);
            Route::patch('/password', [ProfileController::class, 'updatePassword']);
            Route::post('/avatar', [ProfileController::class, 'updateAvatar']);
            Route::delete('/avatar', [ProfileController::class, 'deleteAvatar']);
         });
         // ============================================
         // Admin Routes (Dengan ResolveContext)
         // ============================================
         Route::middleware([ResolveActiveContext::class])->prefix('admin')->group(function() {
            // Options routes (untuk dropdown)
            Route::prefix('options')->group(function() {
               Route::get('/permissions', [OptionController::class, 'permissions']);
               Route::get('/permissions-all', [OptionController::class, 'permissionsAll']);
               Route::get('/roles', [OptionController::class, 'roles']);
               Route::get('/roles-all', [OptionController::class, 'rolesAll']);
               Route::get('/users', [OptionController::class, 'users']);
               Route::get('/academic-years', [OptionController::class, 'academicYears']);
               Route::get('/institution-levels', [OptionController::class, 'institutionLevels']);
               Route::get('/institutions', [OptionController::class, 'institutions']);
               Route::get('/institutions/by-level/{levelId}', [OptionController::class, 'institutionsByLevel']);
            });
            // Settings
            Route::post('settings', [SettingController::class, 'store']);
            Route::get('settings', [SettingController::class, 'index']);
            // Users
            Route::get('users', [UserController::class, 'index']);
            Route::post('users', [UserController::class, 'store']);
            Route::get('users/{user}', [UserController::class, 'show']);
            Route::put('users/{user}', [UserController::class, 'update']);
            Route::post('users/{user}', [UserController::class, 'update']); // Untuk FormData
            Route::delete('users/{user}', [UserController::class, 'destroy']);
            // Roles
            Route::get('roles', [RoleController::class, 'index']);
            Route::post('roles', [RoleController::class, 'store']);
            Route::get('roles/{role}', [RoleController::class, 'show']);
            Route::put('roles/{role}', [RoleController::class, 'update']);
            Route::patch('roles/{role}', [RoleController::class, 'update']);
            Route::delete('roles/{role}', [RoleController::class, 'destroy']);
            // Permissions
            Route::get('permissions', [PermissionController::class, 'index']);
            Route::post('permissions', [PermissionController::class, 'store']);
            Route::get('permissions/{permission}', [PermissionController::class, 'show']);
            Route::put('permissions/{permission}', [PermissionController::class, 'update']);
            Route::patch('permissions/{permission}', [PermissionController::class, 'update']);
            Route::delete('permissions/{permission}', [PermissionController::class, 'destroy']);
            // Academic Year
            Route::get('academic-years', [AcademicYearController::class, 'index']);
            Route::post('academic-years', [AcademicYearController::class, 'store']);
            Route::get('academic-years/{academic_year}', [AcademicYearController::class, 'show']);
            Route::put('academic-years/{academic_year}', [AcademicYearController::class, 'update']);
            Route::delete('academic-years/{academic_year}', [AcademicYearController::class, 'destroy']);
            Route::post('academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate']);
            // Institution Levels
            Route::prefix('institution-levels')->group(function() {
               Route::get('/', [InstitutionLevelController::class, 'index']);
               Route::get('/all', [InstitutionLevelController::class, 'all']);
               Route::post('/', [InstitutionLevelController::class, 'store']);
               Route::get('/{id}', [InstitutionLevelController::class, 'show']);
               Route::put('/{id}', [InstitutionLevelController::class, 'update']);
               Route::delete('/{id}', [InstitutionLevelController::class, 'destroy']);
            });
            // Institutions
            Route::prefix('institutions')->group(function() {
               Route::get('/', [InstitutionController::class, 'index']);
               Route::get('/all', [InstitutionController::class, 'all']);
               Route::get('/count', [InstitutionController::class, 'count']);
               Route::get('/by-level/{levelId}', [InstitutionController::class, 'byLevel']);
               Route::post('/', [InstitutionController::class, 'store']);
               Route::patch('/{npsn}/toggle-active', [InstitutionController::class, 'toggleActive']);
               Route::patch('/{npsn}/activate', [InstitutionController::class, 'activate']);
               Route::patch('/{npsn}/deactivate', [InstitutionController::class, 'deactivate']);
               Route::get('/{npsn}', [InstitutionController::class, 'show']);
               Route::put('/{npsn}', [InstitutionController::class, 'update']);
               Route::delete('/{npsn}', [InstitutionController::class, 'destroy']);
            });
            // Institution Headmasters
            Route::prefix('institution-headmasters')->group(function() {
               Route::get('/', [InstitutionHeadmasterController::class, 'index']);
               Route::post('/', [InstitutionHeadmasterController::class, 'store']);
               Route::get('/by-institution-year/{npsn}/{academicYearId}', [
                  InstitutionHeadmasterController::class,
                  'getByInstitutionAndYear',
               ]);
               Route::get('/{id}', [InstitutionHeadmasterController::class, 'show']);
               Route::put('/{id}', [InstitutionHeadmasterController::class, 'update']);
               Route::delete('/{id}', [InstitutionHeadmasterController::class, 'destroy']);
            });
         });
      });
   });