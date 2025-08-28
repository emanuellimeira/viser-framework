<?php

namespace App\Models;

use Viser\Database\Model;

/**
 * User Model
 * Example model demonstrating ORM usage
 */
class User extends Model
{
    /**
     * The table associated with the model
     */
    protected static string $table = 'users';

    /**
     * The primary key for the model
     */
    protected static string $primaryKey = 'id';

    /**
     * The attributes that are mass assignable
     */
    protected array $fillable = [
        'name',
        'email',
        'password',
        'created_at',
        'updated_at'
    ];

    /**
     * The attributes that should be hidden for serialization
     */
    protected array $hidden = [
        'password'
    ];

    /**
     * Find a user by email
     */
    public static function findByEmail(string $email): ?static
    {
        return static::where('email', '=', $email)->first();
    }

    /**
     * Get active users
     */
    public static function getActiveUsers(): array
    {
        return static::where('status', '=', 'active')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Create a new user with hashed password
     */
    public static function createUser(array $data): static
    {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        return static::create($data);
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    /**
     * Update user password
     */
    public function updatePassword(string $newPassword): bool
    {
        $this->password = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->updated_at = date('Y-m-d H:i:s');
        
        return $this->save();
    }

    /**
     * Get user's full name
     */
    public function getFullName(): string
    {
        return $this->name ?? 'Unknown User';
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool
    {
        return ($this->status ?? 'inactive') === 'active';
    }

    /**
     * Override save to update timestamps
     */
    public function save(): bool
    {
        if (!$this->exists) {
            $this->created_at = $this->created_at ?? date('Y-m-d H:i:s');
        }
        
        $this->updated_at = date('Y-m-d H:i:s');
        
        return parent::save();
    }
}