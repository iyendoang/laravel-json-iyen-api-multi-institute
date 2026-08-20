<?php

   namespace App\Http\Middleware;

   use App\Models\AcademicYear;
   use Closure;
   use Illuminate\Http\Request;
   use Symfony\Component\HttpFoundation\Response;

   class ResolveActiveContext
   {
      /**
       * Handle an incoming request.
       *
       * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
       */
      public function handle(Request $request, Closure $next): Response {
         $user = auth('api')->user();
         // Jika tidak ada user (guest), lanjutkan tanpa context
         if(!$user){
            return $next($request);
         }
         // Super-admin: tidak perlu context (bisa akses semua)
         if($user->hasRole('super-admin')){
            sidoel_set_context(NULL, NULL);

            return $next($request);
         }
         // ============================================
         // Decrypt Institution dari Header
         // ============================================
         $npsn          = NULL;
         $encryptedNpsn = $request->header('X-Institution');
         if($encryptedNpsn){
            $npsn = sidoel_decrypt($encryptedNpsn);
            // Validasi user punya akses ke institusi ini
            if($npsn && !$user->hasInstitution($npsn)){
               return response()->json([
                  'status'  => 'error',
                  'message' => 'Anda tidak memiliki akses ke institusi ini',
               ], 403);
            }
         }
         // Fallback: jika tidak ada header, gunakan primary institution
         if(!$npsn){
            $primaryInstitution = $user
               ->userInstitutions()
               ->where('is_primary', true)
               ->first();
            if($primaryInstitution){
               $npsn = $primaryInstitution->institution_npsn;
            }
         }
         // ============================================
         // Decrypt Academic Year dari Header
         // ============================================
         $academicYearId  = NULL;
         $encryptedYearId = $request->header('X-Academic-Year');
         if($encryptedYearId){
            $academicYearId = sidoel_decrypt($encryptedYearId);
         }
         // Fallback: jika tidak ada header, gunakan academic year aktif
         if(!$academicYearId){
            $activeYear = AcademicYear::where('active', true)->first();
            if($activeYear){
               $academicYearId = $activeYear->id;
            }
         }
         // ============================================
         // Set context ke config untuk akses global
         // ============================================
         sidoel_set_context($npsn, $academicYearId);
         // Juga set ke request untuk akses di controller
         $request->merge([
            'active_institution_npsn' => $npsn,
            'active_academic_year_id' => $academicYearId,
         ]);

         return $next($request);
      }
   }