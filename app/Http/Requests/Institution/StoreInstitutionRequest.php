<?php

   namespace App\Http\Requests\Institution;

   use Illuminate\Foundation\Http\FormRequest;

   class StoreInstitutionRequest extends FormRequest
   {
      /**
       * Determine if the user is authorized to make this request.
       */
      public function authorize(): bool {
         return true;
      }

      /**
       * Get the validation rules that apply to the request.
       */
      public function rules(): array {
         return [
            'npsn'                 => [
               'required',
               'string',
               'size:10',
               'unique:institutions,npsn',
               'regex:/^[0-9]+$/',
            ],
            'nsm'                  => [
               'nullable',
               'string',
               'size:12',
               'unique:institutions,nsm',
               'regex:/^[0-9]+$/',
            ],
            'name'                 => [
               'required',
               'string',
               'max:255',
            ],
            'logo'                 => [
               'nullable',
               'image',
               'mimes:jpeg,png,jpg,svg',
               'max:2048', // Max 2MB
            ],
            'institution_level_id' => [
               'required',
               'integer',
               'exists:institution_levels,id',
            ],
            'status'               => [
               'required',
               'string',
               'in:negeri,swasta',
            ],
            'address'              => ['nullable', 'string', 'max:255'],
            'village'              => ['nullable', 'string', 'max:100'],
            'sub_district'         => ['nullable', 'string', 'max:100'],
            'district'             => ['nullable', 'string', 'max:100'],
            'province'             => ['nullable', 'string', 'max:100'],
            'postal_code'          => ['nullable', 'string', 'max:10'],
            'phone'                => ['nullable', 'string', 'max:20'],
            'email'                => ['nullable', 'email', 'max:100'],
            'website'              => ['nullable', 'string', 'max:100'],
            'is_active'            => ['boolean'],
         ];
      }

      /**
       * Get custom messages for validator errors.
       */
      public function messages(): array {
         return [
            'npsn.required'                 => 'NPSN wajib diisi',
            'npsn.size'                     => 'NPSN harus 10 digit',
            'npsn.unique'                   => 'NPSN sudah terdaftar',
            'npsn.regex'                    => 'NPSN hanya boleh berisi angka',
            'nsm.size'                      => 'NSM harus 12 digit',
            'nsm.unique'                    => 'NSM sudah terdaftar',
            'nsm.regex'                     => 'NSM hanya boleh berisi angka',
            'name.required'                 => 'Nama institusi wajib diisi',
            'name.max'                      => 'Nama institusi maksimal 255 karakter',
            'logo.image'                    => 'File harus berupa gambar',
            'logo.mimes'                    => 'Format logo harus jpeg, png, jpg, atau svg',
            'logo.max'                      => 'Ukuran logo maksimal 2MB',
            'institution_level_id.required' => 'Jenjang lembaga wajib dipilih',
            'institution_level_id.exists'   => 'Jenjang lembaga tidak valid',
            'status.required'               => 'Status wajib dipilih',
            'status.in'                     => 'Status tidak valid',
            'email.email'                   => 'Format email tidak valid',
         ];
      }
   }