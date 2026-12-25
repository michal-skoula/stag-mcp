<?php

namespace App\Models;

use Database\Factories\UserPreferencesFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores the user's preferences (settings) used for modifying default tool behavior.
 *
 * @property string|null $city
 * @property string|null $stag_role STAG login of the role to act as.
 * @property bool $stag_role_teaches
 * @property string|null $language "cs" or "en", null for Czech.
 */
class UserPreferences extends Model
{
    /** @use HasFactory<UserPreferencesFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['stag_role_teaches' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
