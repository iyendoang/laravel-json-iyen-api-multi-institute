<?php
   //   app/Helpers/GeneralHelper.php
   use Carbon\Carbon;

   if(!function_exists('sidoel_encrypt')){
      /**
       * Enkripsi ID (AES-128-CBC + HMAC + URL Safe)
       */
      function sidoel_encrypt($value) {
         $secretKey = config('services.sidoel.secret_key');
         if(!$secretKey){
            throw new Exception('Sidoel secret key not configured.');
         }
         // Binary key (lebih benar daripada hex string)
         $key       = substr(hash('sha256', $secretKey, true), 0, 16);
         $cipher    = 'aes-128-cbc';
         $ivLength  = openssl_cipher_iv_length($cipher);
         $iv        = random_bytes($ivLength);
         $encrypted = openssl_encrypt(
            (string) $value,
            $cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
         );
         if($encrypted === false){
            return NULL;
         }
         // Tambahkan MAC untuk integrity check
         $mac      = hash_hmac('sha256', $iv . $encrypted, $key, true);
         $combined = $iv . $mac . $encrypted;

         // URL-safe base64
         return rtrim(strtr(base64_encode($combined), '+/', '-_'), '=');
      }
   }
   if(!function_exists('sidoel_decrypt')){
      /**
       * Dekripsi ID dengan Integrity Check
       */
      function sidoel_decrypt($value) {
         $secretKey = config('services.sidoel.secret_key');
         if(!$secretKey){
            return NULL;
         }
         $key      = substr(hash('sha256', $secretKey, true), 0, 16);
         $cipher   = 'aes-128-cbc';
         $ivLength = openssl_cipher_iv_length($cipher);
         // Decode URL-safe base64
         $data = base64_decode(strtr($value, '-_', '+/'));
         if(!$data){
            return NULL;
         }
         $iv        = substr($data, 0, $ivLength);
         $mac       = substr($data, $ivLength, 32);
         $encrypted = substr($data, $ivLength+32);
         // Validasi MAC (anti tampering)
         $calculatedMac = hash_hmac('sha256', $iv . $encrypted, $key, true);
         if(!hash_equals($mac, $calculatedMac)){
            return NULL;
         }
         $decrypted = openssl_decrypt(
            $encrypted,
            $cipher,
            $key,
            OPENSSL_RAW_DATA,
            $iv
         );

         return $decrypted !== false ? $decrypted : NULL;
      }
   }
   if(!function_exists('sidoel_encrypt_check')){
      /**
       * Memeriksa apakah nilai mentah (plain) cocok dengan token enkripsi
       * (Aman dari Timing Attack seperti Hash::check)
       * * @param mixed $plainValue Nilai asli sebelum dienkripsi (misal: ID 45)
       *
       * @param string|null $encryptedValue Token hasil enkripsi sidoel_encrypt
       *
       * @return bool
       */
      function sidoel_encrypt_check($plainValue, $encryptedValue): bool {
         if(empty($encryptedValue) || is_null($plainValue)){
            return false;
         }
         // 1. Coba dekripsi token terlebih dahulu
         $decrypted = sidoel_decrypt($encryptedValue);
         // 2. Jika gagal didekripsi (palsu/telah dimodifikasi), langsung kembalikan false
         if($decrypted === NULL){
            return false;
         }

         // 3. Bandingkan secara aman menggunakan hash_equals
         return hash_equals((string) $decrypted, (string) $plainValue);
      }
   }
   if(!function_exists('sidoel_set_context')){
      /**
       * Set context aktif (institution & academic year) ke config
       */
      function sidoel_set_context(?string $npsn, ?string $academicYearId): void {
         config([
            'sidoel.active_institution_npsn' => $npsn,
            'sidoel.active_academic_year_id' => $academicYearId,
         ]);
      }
   }
   if(!function_exists('sidoel_active_institution')){
      /**
       * Get active institution NPSN dari context
       */
      function sidoel_active_institution(): ?string {
         return config('sidoel.active_institution_npsn');
      }
   }
   if(!function_exists('sidoel_active_academic_year')){
      /**
       * Get active academic year ID dari context
       */
      function sidoel_active_academic_year(): ?string {
         return config('sidoel.active_academic_year_id');
      }
   }
   // ============================================
   // 🔥 TAMBAHKAN HELPER INI
   // ============================================
   if(!function_exists('sidoel_has_institution_access')){
      /**
       * Check if user has access to institution
       *
       * @param string|null $npsn NPSN yang akan dicek (jika null, cek context aktif)
       *
       * @return bool
       */
      function sidoel_has_institution_access(?string $npsn = NULL): bool {
         $user = auth('api')->user();
         if(!$user){
            return false;
         }
         // Super-admin selalu punya akses
         if($user->hasRole('super-admin')){
            return true;
         }
         // Jika npsn tidak diberikan, gunakan context aktif
         if($npsn === NULL){
            $npsn = sidoel_active_institution();
         }
         if(!$npsn){
            return false;
         }

         return $user->hasInstitution($npsn);
      }
   }
   // ============================================
   // 🔥 TAMBAHKAN HELPER UNTUK ACADEMIC YEAR ACCESS
   // ============================================
   if(!function_exists('sidoel_active_context')){
      /**
       * Get active context (institution & academic year)
       *
       * @return array{institution_npsn: string|null, academic_year_id: string|null}
       */
      function sidoel_active_context(): array {
         return [
            'institution_npsn' => sidoel_active_institution(),
            'academic_year_id' => sidoel_active_academic_year(),
         ];
      }
   }