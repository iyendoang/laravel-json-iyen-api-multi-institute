<?php

   namespace App\Http\Requests\Institution;

   use Illuminate\Foundation\Http\FormRequest;
   use Illuminate\Validation\Rule;

   class UpdateInstitutionRequest extends FormRequest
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
         $npsn = $this->route('npsn');

         return [
            'nsm'                  => [
               'nullable',
               'string',
               'size:12',
               Rule::unique('institutions', 'nsm')->ignore($npsn, 'npsn'),
               'regex:/^[0-9]+$/',
            ],
            'name'                 => [
               'required',
               'string',
               'max:255',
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
            'nsm.size'                      => 'NSM harus 12 digit',
            'nsm.unique'                    => 'NSM sudah terdaftar',
            'nsm.regex'                     => 'NSM hanya boleh berisi angka',
            'name.required'                 => 'Nama institusi wajib diisi',
            'name.max'                      => 'Nama institusi maksimal 255 karakter',
            'institution_level_id.required' => 'Jenjang lembaga wajib dipilih',
            'institution_level_id.exists'   => 'Jenjang lembaga tidak valid',
            'status.required'               => 'Status wajib dipilih',
            'status.in'                     => 'Status tidak valid',
            'email.email'                   => 'Format email tidak valid',
         ];
      }

      /**
       * Prepare the data for validation.
       */
      protected function prepareForValidation(): void {
         // Set nsm to null if empty
         if(empty($this->nsm)){
            $this->merge(['nsm' => NULL]);
         }
         // Trim all string inputs
         $this->merge([
            'nsm'          => $this->nsm ? trim($this->nsm) : NULL,
            'name'         => $this->name ? trim($this->name) : NULL,
            'address'      => $this->address ? trim($this->address) : NULL,
            'village'      => $this->village ? trim($this->village) : NULL,
            'sub_district' => $this->sub_district ? trim($this->sub_district) : NULL,
            'district'     => $this->district ? trim($this->district) : NULL,
            'province'     => $this->province ? trim($this->province) : NULL,
            'postal_code'  => $this->postal_code ? trim($this->postal_code) : NULL,
            'phone'        => $this->phone ? trim($this->phone) : NULL,
            'email'        => $this->email ? trim($this->email) : NULL,
            'website'      => $this->website ? trim($this->website) : NULL,
         ]);
      }
   }