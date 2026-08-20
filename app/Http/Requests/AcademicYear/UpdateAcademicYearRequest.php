<?php

   namespace App\Http\Requests\AcademicYear;

   use Illuminate\Contracts\Validation\Validator;
   use Illuminate\Foundation\Http\FormRequest;
   use Illuminate\Http\Exceptions\HttpResponseException;

   class UpdateAcademicYearRequest extends FormRequest
   {
      public function authorize(): bool {
         return $this->user()->hasPermissionTo('edit-academic-years');
      }

      public function rules(): array {
         $academicYearId = $this->route('academic_year');

         return [
            'code'   => ['sometimes', 'string', 'max:50', 'unique:academic_years,code,' . $academicYearId],
            'name'   => ['sometimes', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
         ];
      }

      public function messages(): array {
         return [
            'code.unique' => 'Kode tahun akademik sudah digunakan.',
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