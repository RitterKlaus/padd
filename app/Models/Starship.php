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
 * @property int $engines
 * @property int $computers
 * @property int $weapons
 * @property int $structure
 * @property int $sensors
 * @property int $communications
 * @property int $command
 * @property int $security
 * @property int $science
 * @property int $conn
 * @property int $engineering
 * @property int $medicine
 * @property int $scale
 * @property int $power
 * @property int $shields
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'space_frame', ...self::SYSTEMS, ...self::DEPARTMENTS, 'scale', 'power', 'shields'])]
class Starship extends Model
{
    /** @use HasFactory<StarshipFactory> */
    use HasFactory;

    /**
     * The systems of a starship, each rated from 0 to 20.
     *
     * @var list<string>
     */
    public const SYSTEMS = ['engines', 'computers', 'weapons', 'structure', 'sensors', 'communications'];

    /**
     * The departments of a starship, each rated from 0 to 10.
     *
     * @var list<string>
     */
    public const DEPARTMENTS = ['command', 'security', 'science', 'conn', 'engineering', 'medicine'];

    /**
     * The attributes shown in the list and the form.
     *
     * @var list<string>
     */
    public const STATS = ['id', 'name', 'space_frame', ...self::SYSTEMS, ...self::DEPARTMENTS, 'scale', 'power', 'shields'];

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
            ...array_fill_keys([...self::SYSTEMS, ...self::DEPARTMENTS], 'integer'),
            'scale' => 'integer',
            'power' => 'integer',
            'shields' => 'integer',
            'is_visible' => 'boolean',
        ];
    }
}
