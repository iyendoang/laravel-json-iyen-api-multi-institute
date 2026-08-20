<?php

   namespace Database\Seeders;

   use App\Models\Institution;
   use App\Models\InstitutionLevel;
   use Illuminate\Database\Seeder;
   use Illuminate\Support\Str;

   class InstitutionSeeder extends Seeder
   {
      /**
       * Run the database seeds.
       */
      public function run(): void {
         $levels = InstitutionLevel::all()->keyBy('code');
         $institutions = [
            // SD Negeri (tanpa NSM)
            [
               'npsn'                   => '20300101',
               'nsm'                    => NULL,
               'name'                   => 'SD Negeri 1 Purwokerto',
               'institution_level_code' => 'SD',
               'status'                 => 'negeri',
               'address'                => 'Jl. Jenderal Sudirman No. 100',
               'village'                => 'Purwokerto Lor',
               'sub_district'           => 'Purwokerto Timur',
               'district'               => 'Banyumas',
               'province'               => 'Jawa Tengah',
               'postal_code'            => '53111',
               'phone'                  => '0281-631234',
               'email'                  => 'sdn1purwokerto@example.com',
               'is_active'              => true,
            ],
            // SMP Negeri (tanpa NSM)
            [
               'npsn'                   => '20300102',
               'nsm'                    => NULL,
               'name'                   => 'SMP Negeri 1 Purwokerto',
               'institution_level_code' => 'SMP',
               'status'                 => 'negeri',
               'address'                => 'Jl. Jenderal Gatot Subroto No. 50',
               'village'                => 'Bancarkembar',
               'sub_district'           => 'Purwokerto Utara',
               'district'               => 'Banyumas',
               'province'               => 'Jawa Tengah',
               'postal_code'            => '53121',
               'phone'                  => '0281-635678',
               'email'                  => 'smpn1purwokerto@example.com',
               'is_active'              => true,
            ],
            // MI Swasta (dengan NSM)
            [
               'npsn'                   => '20300105',
               'nsm'                    => '111233020001',
               'name'                   => 'MI Muhammadiyah Purwokerto',
               'institution_level_code' => 'MI',
               'status'                 => 'swasta',
               'address'                => 'Jl. Masjid No. 10',
               'village'                => 'Kauman',
               'sub_district'           => 'Purwokerto Timur',
               'district'               => 'Banyumas',
               'province'               => 'Jawa Tengah',
               'postal_code'            => '53111',
               'phone'                  => '0281-632345',
               'email'                  => 'mimuhammadiyah@example.com',
               'is_active'              => true,
            ],
            // MTs Swasta (dengan NSM)
            [
               'npsn'                   => '20300106',
               'nsm'                    => '121233020002',
               'name'                   => 'MTs Muhammadiyah Purwokerto',
               'institution_level_code' => 'MTs',
               'status'                 => 'swasta',
               'address'                => 'Jl. Masjid No. 15',
               'village'                => 'Kauman',
               'sub_district'           => 'Purwokerto Timur',
               'district'               => 'Banyumas',
               'province'               => 'Jawa Tengah',
               'postal_code'            => '53111',
               'phone'                  => '0281-632346',
               'email'                  => 'mtsmuhammadiyah@example.com',
               'is_active'              => true,
            ],
         ];
         foreach($institutions as $institution) {
            $level = $levels[$institution['institution_level_code']] ?? NULL;
            if($level){
               unset($institution['institution_level_code']);
               $institution['institution_level_id'] = $level->id;
               // Generate slug
               $institution['slug'] = Str::slug($institution['name']);
               Institution::updateOrCreate(
                  ['npsn' => $institution['npsn']],
                  $institution
               );
            }
         }
      }
   }