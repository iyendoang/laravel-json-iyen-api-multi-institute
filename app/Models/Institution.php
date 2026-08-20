<?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;
   use Illuminate\Database\Eloquent\SoftDeletes;
   use Illuminate\Support\Str;

   class Institution extends Model
   {
      use HasFactory;
      use SoftDeletes;

      /**
       * Primary key adalah npsn (string)
       *
       * @var string
       */
      protected $primaryKey = 'npsn';
      /**
       * Indicates if the IDs are auto-incrementing.
       *
       * @var bool
       */
      public $incrementing = false;
      /**
       * The "type" of the primary key ID.
       *
       * @var string
       */
      protected $keyType = 'string';
      /**
       * The attributes that are mass assignable.
       *
       * @var array<int, string>
       */
      protected $fillable = [
         'npsn',
         'nsm',
         'name',
         'slug',
         'logo',
         'institution_level_id',
         'status',
         'address',
         'village',
         'sub_district',
         'district',
         'province',
         'postal_code',
         'phone',
         'email',
         'website',
         'is_active',
      ];
      /**
       * The attributes that should be cast.
       *
       * @var array<string, string>
       */
      protected $casts = [
         'is_active' => 'boolean',
      ];
      /**
       * The accessors to append to the model's array form.
       *
       * @var array<int, string>
       */
      protected $appends = [
         'full_address',
         'short_address',
         'status_label',
         'logo_url',
      ];

      /**
       * Boot the model.
       */
      protected static function booted(): void {
         static::saving(function(Institution $institution) {
            if(empty($institution->slug)){
               $institution->slug = $institution->generateUniqueSlug($institution->name, $institution->npsn);
            }
            else if($institution->isDirty('name') && !$institution->isDirty('slug')){
               $institution->slug = $institution->generateUniqueSlug($institution->name, $institution->npsn);
            }
         });
      }

      /**
       * Generate unique slug for institution.
       */
      protected function generateUniqueSlug(string $name, ?string $excludeNpsn = NULL): string {
         $slug         = Str::slug($name);
         $originalSlug = $slug;
         $counter      = 1;
         while(self::where('slug', $slug)
                   ->when($excludeNpsn, fn($query) => $query->where('npsn', '!=', $excludeNpsn))
                   ->exists()
         ) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
         }

         return $slug;
      }

      /**
       * Get the institution level that owns the institution.
       */
      public function institutionLevel() {
         return $this->belongsTo(InstitutionLevel::class, 'institution_level_id');
      }

      /**
       * Get the users for the institution.
       */
      public function users() {
         return $this
            ->belongsToMany(
               User::class,
               'user_institutions',
               'institution_npsn',
               'user_id',
               'npsn',
               'id'
            )->withPivot('is_primary')
            ->withTimestamps();
      }

      /**
       * Get the headmasters for the institution.
       */
      public function headmasters() {
         return $this->hasMany(InstitutionHeadmaster::class, 'institution_npsn', 'npsn');
      }

      /**
       * Get the students for the institution.
       */
      public function students() {
         return $this->hasMany(Student::class, 'institution_npsn', 'npsn');
      }

      /**
       * Scope a query to only include active institutions.
       */
      public function scopeActive($query) {
         return $query->where('is_active', true);
      }

      /**
       * Scope a query to only include inactive institutions.
       */
      public function scopeInactive($query) {
         return $query->where('is_active', false);
      }

      /**
       * Scope a query to only include negeri institutions.
       */
      public function scopeNegeri($query) {
         return $query->where('status', 'negeri');
      }

      /**
       * Scope a query to only include swasta institutions.
       */
      public function scopeSwasta($query) {
         return $query->where('status', 'swasta');
      }

      /**
       * Scope a query to only include madrasah (has NSM).
       */
      public function scopeMadrasah($query) {
         return $query->whereNotNull('nsm');
      }

      /**
       * Scope a query to only include non-madrasah (no NSM).
       */
      public function scopeNonMadrasah($query) {
         return $query->whereNull('nsm');
      }

      /**
       * Scope a query for searching institutions.
       */
      public function scopeSearch($query, string $search) {
         return $query->where(function($query) use ($search) {
            $query
               ->where('npsn', 'like', "%{$search}%")
               ->orWhere('nsm', 'like', "%{$search}%")
               ->orWhere('name', 'like', "%{$search}%")
               ->orWhere('district', 'like', "%{$search}%")
               ->orWhere('province', 'like', "%{$search}%");
         });
      }

      /**
       * Scope a query to filter by institution level.
       */
      public function scopeByLevel($query, int $levelId) {
         return $query->where('institution_level_id', $levelId);
      }

      /**
       * Get the route key for the model.
       */
      public function getRouteKeyName(): string {
         return 'npsn';
      }

      /**
       * Get full address attribute.
       */
      public function getFullAddressAttribute(): string {
         $parts = array_filter([
            $this->address,
            $this->village,
            $this->sub_district,
            $this->district,
            $this->province,
            $this->postal_code ? "Kode Pos: {$this->postal_code}" : NULL,
         ]);

         return implode(', ', $parts);
      }

      /**
       * Get short address attribute.
       */
      public function getShortAddressAttribute(): string {
         $parts = array_filter([
            $this->address,
            $this->district,
            $this->province,
         ]);

         return implode(', ', $parts);
      }

      /**
       * Get status label attribute.
       */
      public function getStatusLabelAttribute(): string {
         return $this->status === 'negeri' ? 'Negeri' : 'Swasta';
      }

      /**
       * Get logo URL attribute.
       */
      public function getLogoUrlAttribute(): ?string {
         if(!$this->logo){
            // Return default logo (UI Avatars dengan nama institusi)
            return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=6366f1&color=fff&size=128';
         }
         // Jika logo adalah URL eksternal (http/https)
         if(filter_var($this->logo, FILTER_VALIDATE_URL)){
            return $this->logo;
         }

         // Jika logo tersimpan di storage public
         return asset('storage/' . $this->logo);
      }

      /**
       * Check if institution is madrasah.
       */
      public function isMadrasah(): bool {
         return !empty($this->nsm);
      }

      /**
       * Get institution identifier (NPSN or NSM).
       */
      public function getIdentifierAttribute(): string {
         return $this->nsm ? : $this->npsn;
      }
   }