<?php

   namespace Database\Seeders;

   use App\Models\AcademicYear;
   use Illuminate\Database\Seeder;

   class AcademicYearSeeder extends Seeder
   {
      public function run(): void {
         $academicYears = [
            [
               'code'   => 'TA-2023',
               'name'   => 'Tahun Akademik 2023/2024',
               'active' => false,
            ],
            [
               'code'   => 'TA-2024',
               'name'   => 'Tahun Akademik 2024/2025',
               'active' => false,
            ],
            [
               'code'   => 'TA-2025',
               'name'   => 'Tahun Akademik 2025/2026',
               'active' => true,
            ],
            [
               'code'   => 'TA-2026',
               'name'   => 'Tahun Akademik 2026/2027',
               'active' => false,
            ],
         ];
         foreach($academicYears as $academicYear) {
            AcademicYear::firstOrCreate(
               ['code' => $academicYear['code']],
               $academicYear
            );
         }
         $this->command->info('AcademicYearSeeder: ' . AcademicYear::count() . ' tahun akademik created successfully!');
      }
   }