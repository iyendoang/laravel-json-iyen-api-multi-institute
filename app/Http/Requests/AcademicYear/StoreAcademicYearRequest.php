<?php

   namespace App\Http\Requests\AcademicYear;

   use Illuminate\Contracts\Validation\Validator;
   use Illuminate\Foundation\Http\FormRequest;
   use Illuminate\Http\Exceptions\HttpResponseException;

   class StoreAcademicYearRequest extends FormRequest
   {
      public function authorize(): bool {
         return $this->user()->hasPermissionTo('create-academic-years');
      }

      public function rules(): array {
         return [
            'code'   => ['required', 'string', 'max:50', 'unique:academic_years,code'],
            'name'   => ['required', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
         ];
      }

      public function messages(): array {
         return [
            'code.required' => 'Kode tahun akademik wajib diisi.',
            'code.unique'   => 'Kode tahun akademik sudah digunakan.',
            'name.required' => 'Nama tahun akademik wajib diisi.',
         ];
      }

      protected function failedValidation(Validator $validator): void {
         throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
         ], 422));
      }
   }