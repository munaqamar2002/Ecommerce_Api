<?php

namespace HMsoft\Cms\Models\Shared;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Models\Sector\Sector;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared Category Model (Scoped using STI).
 * Categories can be assigned to various models like Posts, Products, etc.,
 * but are separated by a 'type' column.
 */
class Category extends GeneralModel
{
    use HasCmsMedia;

    /**
     * The table associated with the model.
     * @var string
     */
    protected $table = "categories";

    /**
     * The attributes that aren't mass assignable.
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['image'];

    public string $cmsMediaSet = 'items';

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_number' => 'integer',
            'parent_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getMorphClass(): string
    {
        return 'category';
    }


    // =================================================================
    // RELATIONS
    // =================================================================

    /**
     * Get the sector that this category belongs to.
     */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'sector_id');
    }

    /**
     * Get all of the translations for the Category.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class, 'category_id');
    }

    public function translation()
    {
        return $this->hasOne(CategoryTranslation::class, 'category_id')
            ->where('locale', app()->getLocale());
    }


    // =================================================================
    // SCOPES
    // =================================================================

    /**
     * Scope a query to only include categories of a given type.
     */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, foreignKey: 'parent_id', localKey: 'id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, foreignKey: 'parent_id', ownerKey: 'id');
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    public function getRelationshipsExtra(): array
    {
        return [
            'translations' => 'translations',
            'translation' => 'translation',
            'sector' => 'sector',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {

        return [
            'name' => 'translation.name',
            'description' => 'translation.description',
            'sector_name' => 'sector.translation.name',
            'image_url' => 'image',
        ];
    }

    public function getFilterableExtra(): array
    {
        return [
            'name',
            'description',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'name',
            'description',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['name', 'description'],
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }


    public function allChildren()
    {
        return self::where('parents_id', 'LIKE', "%," . $this->id . ",%");
    }

    /** هل الفئة هي جذر (Root)؟ */
    public function isRoot(): bool
    {
        return is_null($this->parent_id);
    }
}
