<?php

   namespace App\Http\Requests\InstitutionHeadmaster;

   use Illuminate\Contracts\Validation\Validator;
   use Illuminate\Foundation\Http\FormRequest;
   use Illuminate\Http\Exceptions\HttpResponseException;

   class StoreInstitutionHeadmasterRequest extends FormRequest
   {
      public function authorize(): bool
      {
         return $this->user()->hasPermissionTo('create-institution-headmasters');
      }

      public function rules(): array
      {
         return [
            'institution_npsn' => [
               'required',
               'string',
               'size:8',
               'exists:institutions,npsn',
            ],
            'academic_year_id' => [
               'required',
               'string',
               'exists:academic_years,id',
            ],
            'name' => [
               'required',
               'string',
               'max:100',
            ],
            'nip' => [
               'nullable',
               'string',
               'max:30',
               'regex:/^[0-9]+$/',
            ],
            'signature' => [
               'nullable',
               'image',
               'mimes:jpeg,png,jpg,svg',
               'max:2048',
            ],
         ];
      }

      public function messages(): array
      {
         return [
            'institution_npsn.required' => 'Institusi wajib dipilih.',
            'institution_npsn.size' => 'NPSN harus 8 digit.',
            'institution_npsn.exists' => 'Institusi tidak valid.',
            'academic_year_id.required' => 'Tahun akademik wajib dipilih.',
            'academic_year_id.exists' => 'Tahun akademik tidak valid.',
            'name.required' => 'Nama kepala sekolah wajib diisi.',
            'name.max' => 'Nama kepala sekolah maksimal 100 karakter.',
            'nip.max' => 'NIP maksimal 30 karakter.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'signature.image' => 'File harus berupa gambar.',
            'signature.mimes' => 'Format tanda tangan harus jpeg, png, jpg, atau svg.',
            'signature.max' => 'Ukuran tanda tangan maksimal 2MB.',
         ];
      }

      protected function failedValidation(Validator $validator): void
      {
         throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
         ], 422));
      }
   }