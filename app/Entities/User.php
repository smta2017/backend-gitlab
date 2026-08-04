<?php

namespace App\Entities;

use App\Notifications\ResetPassword;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use RuntimeException;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\Role as RoleEnum;

/**
 * Class User.
 *
 * @property mixed $id
 * @property mixed $first_name
 * @property mixed $last_name
 * @property mixed $email
 * @property mixed $notes
 * @property mixed $password
 * @property mixed $id_number
 * @property mixed $role_id
 * @property mixed $added_by
 * @property mixed $last_login
 * @property mixed $expertise_segment
 * @property mixed $email_verified_at
 * @property mixed $remember_token
 * @property mixed $last_token
 * @property mixed $created_at
 * @property mixed $updated_at
 * @property mixed $deleted_at
 * @property Entity $entity
 * @property BelongsToMany $EntityUserEntity
 * @package namespace App\Entities;
 * @method static User find(mixed $getAuthIdentifier)
 */
class User extends Authenticatable implements JWTSubject
{
    use TransformableTrait, Notifiable, SoftDeletes;

    use HasApiTokens, HasFactory;





    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'deleted_at' => 'datetime'
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name', 'last_name', 'email','id_number', 'password', 'notes', 'role_id', 'added_by', 'last_login', 'expertise_segment'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'last_token'
    ];


    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims(): array
    {
        return ["role_id" => $this->role_id];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));

    }

    /**
     * Get role that owns the user
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The campaigns that belong to the user.
     */
    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class)->withPivot('entity_id', 'pillar_id', 'assessment_type');
    }

    public function isEntityCoordinator(): bool
    {
        return $this->role_id === RoleEnum::ENTITY_COORDINATOR;
    }

    public function isEntityUser(): bool
    {
        return $this->role_id === RoleEnum::ENTITY_USER;
    }

    public function isAssessor(): bool
    {
        return $this->role_id === RoleEnum::ASSESSOR;
    }

    public function isAdvisor(): bool
    {
        return ($this->role_id === RoleEnum::ADVISOR || $this->role_id === RoleEnum::QUALITY);
    }

    public function isExecutiveManager(): bool
    {
        return $this->role_id === RoleEnum::EXECUTIVE_MANAGER;
    }

    public function isMasterAssessor(): bool
    {
        return $this->role_id === RoleEnum::MASTER_ASSESSOR;
    }

    /**
     * Check if this user is System admin or not
     * @return bool
     */
    public function isAdmin(): bool
    {
        return ($this->role_id === RoleEnum::SYSTEM_ADMIN);
    }

    /**
     * Check if this user has Id Number Or not
     * @return bool
     */
    public function isHasIdNumber(): bool
    {
        return !empty($this->id_number);
    }


    /**
     * The entity that belong to entity coordinator.
     * @throws Exception
     */
    public function entity(): BelongsTo
    {
        $entity = $this->belongsTo(Entity::class, 'id', 'entity_coordinator_id');
        if ($entity->count() > 0) {
            return $entity;
        }

        throw new RuntimeException("No Entity is assigned to your account!", 400);
    }

    public function entityUser(): HasMany
    {
        return $this->hasMany(__CLASS__, 'added_by', 'id');
    }

    public function pillars(int $campaign_id = 0, Entity $entity = null): BelongsToMany
    {
        $return = $this->belongsToMany(Pillar::class, 'campaign_user');
        if (!empty($campaign_id) && $entity) {
            $return = $return->where('campaign_id', '=', $campaign_id)
                ->where('entity_id', '=', $entity->id)
                ->groupBy('pillar_id');
        }
        return $return->orderBy('pillar_id', 'ASC');
    }

    public function EntityUserEntity(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'entity_user');
    }
}
