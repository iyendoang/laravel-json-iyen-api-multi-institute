<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Concerns\HasUlids;
   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\SoftDeletes;
   use Illuminate\Foundation\Auth\User as Authenticatable;
   use Illuminate\Notifications\Notifiable;
   use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
   use Spatie\Permission\Traits\HasRoles;

   class User extends Authenticatable implements JWTSubject
   {
      use HasFactory;
      use HasUlids;
      use HasRoles;
      use Notifiable;
      use SoftDeletes;

      protected $fillable = [
         'name',
         'email',
         'password',
         'avatar',
         'phone',
         'bio',
         'address',
         'city',
         'country',
         'postal_code',
      ];
      protected $hidden = [
         'password',
         'remember_token',
      ];

      protected function casts(): array {
         return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
         ];
      }

      public function institutions() {
         return $this
            ->belongsToMany(
               Institution::class,
               'user_institutions',
               'user_id',
               'institution_npsn',
               'id',
               'npsn'
            )->withPivot('is_primary')
            ->withTimestamps();
      }

      /**
       * Get the user institutions (pivot records).
       */
      public function userInstitutions() {
         return $this->hasMany(UserInstitution::class, 'user_id', 'id');
      }

      /**
       * Get the primary institution for the user.
       */
      public function primaryInstitution() {
         return $this
            ->belongsToMany(
               Institution::class,
               'user_institutions',
               'user_id',
               'institution_npsn',
               'id',
               'npsn'
            )->wherePivot('is_primary', true)
            ->withPivot('is_primary')
            ->withTimestamps();
      }

      /**
       * Check if user has institution access
       */
      public function hasInstitution(string $npsn): bool {
         return $this
            ->userInstitutions()
            ->where('institution_npsn', $npsn)
            ->exists();
      }

      /**
       * Check if institution is primary for this user
       */
      public function isPrimaryInstitution(string $npsn): bool {
         return UserInstitution::isPrimary($this->id, $npsn);
      }

      /**
       * Get all institution npsn for this user
       */
      public function getInstitutionNpsns(): array {
         return UserInstitution::getInstitutionsForUser($this->id);
      }

      /**
       * Set primary institution for this user
       */
      public function setPrimaryInstitution(string $npsn): void {
         UserInstitution::setPrimary($this->id, $npsn);
      }

      public function getJWTIdentifier(): mixed {
         return $this->getKey();
      }

      public function getJWTCustomClaims(): array {
         return [
            'uid'   => $this->id,
            'name'  => $this->name,
            'email' => $this->email,
         ];
      }

      /**
       * Get the user's role name (single role)
       */
      public function getRoleAttribute(): ?string {
         return $this->roles->first()?->name;
      }

      /**
       * Get all permissions including those from role
       */
      public function getAllPermissionsAttribute(): array {
         return $this->getAllPermissions()->pluck('name')->toArray();
      }

      /**
       * Assign a single role to user
       */
      public function assignSingleRole(string $roleName): void {
         $this->syncRoles([$roleName]);
      }

      /**
       * Get avatar URL
       */
      public function getAvatarUrlAttribute(): ?string {
         if($this->avatar){
            if(filter_var($this->avatar, FILTER_VALIDATE_URL)){
               return $this->avatar;
            }

            return asset('storage/' . $this->avatar);
         }

         return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=6366f1&color=fff';
      }
   }