<?php

   namespace Database\Seeders;

   use App\Models\User;
   use App\Models\Institution;
   use App\Models\UserInstitution;
   use Illuminate\Database\Seeder;

   class UserInstitutionSeeder extends Seeder
   {
      public function run(): void {
         $institutions = Institution::all();

         if($institutions->isEmpty()){
            return;
         }

         // Ambil semua user yang TIDAK memiliki role super-admin
         $users = User::whereDoesntHave('roles', function($query) {
            $query->where('name', 'super-admin');
         })->get();

         if($users->isEmpty()){
            $this->command->info('Tidak ada user non-super-admin untuk di-assign institusi.');
            return;
         }

         // Assign institusi untuk setiap user non-super-admin
         foreach($users as $index => $user) {
            // Tentukan berapa institusi yang akan di-assign (bergantian 1-3 institusi)
            $institutionCount = ($index % 3) + 1; // 1, 2, atau 3 institusi

            // Ambil institusi sesuai dengan index user
            $assignedInstitutions = $institutions->slice(0, $institutionCount);

            foreach($assignedInstitutions as $institutionIndex => $institution) {
               UserInstitution::updateOrCreate(
                  [
                     'user_id'          => $user->id,
                     'institution_npsn' => $institution->npsn,
                  ],
                  [
                     'is_primary' => $institutionIndex === 0, // Institusi pertama sebagai primary
                  ]
               );
            }

            $this->command->info("User: {$user->name} ({$user->email}) - Assigned {$institutionCount} institusi.");
         }

         $this->command->info('UserInstitutionSeeder selesai.');
      }
   }