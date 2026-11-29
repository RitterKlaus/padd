<?php

namespace App\Models;

use App\Enums\StatLevel;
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
 * @property int $resistance
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'space_frame', ...self::SYSTEMS, ...self::DEPARTMENTS, 'scale', 'power', 'shields', 'resistance'])]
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
    public const STATS = ['id', 'name', 'space_frame', ...self::SYSTEMS, ...self::DEPARTMENTS, 'scale', 'power', 'shields', 'resistance'];

    /**
     * Get the level of a system or department value for its color on the PADD.
     * Systems are low below 7, medium from 7 to 9 and high from 10. Departments
     * are low up to 2, medium at 3 and 4 and high from 5. Other values have no level.
     */
    public function statLevel(string $stat): ?StatLevel
    {
        $thresholds = match (true) {
            in_array($stat, self::SYSTEMS, true) => ['medium' => 7, 'high' => 10],
            in_array($stat, self::DEPARTMENTS, true) => ['medium' => 3, 'high' => 5],
            default => null,
        };

        if ($thresholds === null) {
            return null;
        }

        $value = (int) $this->getAttribute($stat);

        return match (true) {
            $value >= $thresholds['high'] => StatLevel::High,
            $value >= $thresholds['medium'] => StatLevel::Medium,
            default => StatLevel::Low,
        };
    }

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
            'resistance' => 'integer',
            'is_visible' => 'boolean',
        ];
    }
}
