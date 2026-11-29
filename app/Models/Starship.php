<?php

namespace App\Models;

use Database\Factories\StarshipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $space_frame
 * @property int $scale
 * @property int $power
 * @property int $shields
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'space_frame', 'scale', 'power', 'shields'])]
class Starship extends Model
{
    /** @use HasFactory<StarshipFactory> */
    use HasFactory;

    /**
     * The attributes shown in the list and the form.
     *
     * @var list<string>
     */
    public const STATS = ['id', 'name', 'space_frame', 'scale', 'power', 'shields'];

    /**
     * Get the user who owns the starship.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scale' => 'integer',
            'power' => 'integer',
            'shields' => 'integer',
        ];
    }
}
