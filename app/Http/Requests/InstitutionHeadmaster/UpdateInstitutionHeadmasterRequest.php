<?php

   namespace App\Http\Requests\InstitutionHeadmaster;

   use Illuminate\Foundation\Http\FormRequest;

   class UpdateInstitutionHeadmasterRequest extends FormRequest
   {
      public function authorize(): bool {
         return true;
      }

      public function rules(): array {
         return [
            'name'      => [
               'required',
               'string',
               'max:100',
            ],
            'nip'       => [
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

      public function messages(): array {
         return [
            'name.required'   => 'Nama kepala sekolah wajib diisi',
            'name.max'        => 'Nama kepala sekolah maksimal 100 karakter',
            'nip.regex'       => 'NIP hanya boleh berisi angka',
            'signature.image' => 'File harus berupa gambar',
            'signature.mimes' => 'Format tanda tangan harus jpeg, png, jpg, atau svg',
            'signature.max'   => 'Ukuran tanda tangan maksimal 2MB',
         ];
      }
   }