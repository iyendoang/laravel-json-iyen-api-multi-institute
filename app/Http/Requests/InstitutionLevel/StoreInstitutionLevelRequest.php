<?php

   namespace App\Http\Requests\InstitutionLevel;

   use Illuminate\Foundation\Http\FormRequest;
   use Illuminate\Validation\Rule;

   class StoreInstitutionLevelRequest extends FormRequest
   {
      public function authorize(): bool {
         return true;
      }

      public function rules(): array {
         return [
            'code'     => [
               'required',
               'string',
               'max:50',
               'unique:institution_levels,code',
               'regex:/^[A-Za-z0-9]+$/',
            ],
            'name'     => [
               'required',
               'string',
               'max:100',
            ],
            'ministry' => [
               'required',
               'string',
               Rule::in(['kemendikbud', 'kemenag']),
            ],
         ];
      }

      public function messages(): array {
         return [
            'code.required'     => 'Kode jenjang wajib diisi',
            'code.max'          => 'Kode jenjang maksimal 50 karakter',
            'code.unique'       => 'Kode jenjang sudah digunakan',
            'code.regex'        => 'Kode jenjang hanya boleh berisi huruf dan angka',
            'name.required'     => 'Nama jenjang wajib diisi',
            'name.max'          => 'Nama jenjang maksimal 100 karakter',
            'ministry.required' => 'Kementerian wajib dipilih',
            'ministry.in'       => 'Kementerian tidak valid',
         ];
      }
   }