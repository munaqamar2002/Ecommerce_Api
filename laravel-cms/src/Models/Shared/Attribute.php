<?php

namespace HMsoft\Cms\Models\Shared;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared Attribute Model (Scoped using STI).
 * Represents an attribute definition (e.g., "Color", "Size") separated by a 'scope' column.
 */
class Attribute extends GeneralModel
{
    use HasCmsMedia;

    /**
     * The table associated with the model.
     * @var string
     */
    protected $table = 'attributes';

    /**
     * The attributes that aren't mass assignable.
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['image'];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'sort_number' => 'integer',
            'is_active' => 'boolean',
            'is_variant' => 'boolean',
            'is_filterable' => 'boolean',
            'is_required' => 'boolean',
            'is_sortable' => 'boolean',
            'is_fast_search' => 'boolean',
            'is_in_card' => 'boolean',
        ];
    }

    public function isRequired(): bool
    {
        $hasColumn = array_key_exists('is_required', $this->getAttributes());
        return $hasColumn ? $this->getAttribute('is_required') : false;
    }

    // =================================================================
    // RELATIONS
    // =================================================================

    /**
     * The categories that this attribute is permissible for.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'attribute_category', 'attribute_id', 'category_id');
    }

    /**
     * Get all of the translations for the Attribute.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(AttributeTranslation::class, 'attribute_id');
    }

    public function translation()
    {
        return $this->hasOne(AttributeTranslation::class, 'attribute_id')
            ->where('locale', app()->getLocale());
    }

    /**
     * Get all of the options for the attribute (for select, radio, checkbox types).
     */
    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class, 'attribute_id', 'id');
    }

    // =================================================================
    // SCOPES
    // =================================================================

    /**
     * Scope a query to only include attributes of a given scope.
     */
    public function scopeOfScope(Builder $query, string $scope): void
    {
        $query->where('scope', $scope);
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    public function getRelationshipsExtra(): array
    {
        return [
            // 'Public API Name' => 'eloquentMethodName'
            'translation' => 'translation',

            'categories' => 'categories',
            'categories'   => [
                'categories',
                'categories.translation',
            ],
            'options'   => [
                'options',
                'options.translation',
            ],
        ];
    }

    /**
     * المسارات أو العلاقات التي يجب أن يتوقف محرك قاعدة البيانات عندها
     * أي مسار أعمق من ذلك (مثل ar.title) سيتم تجاهله في الـ SQL ومعالجته في الـ Resource
     */
    public function getTerminalPaths(): array
    {
        return [
            'translation',
            'translations',
            // 'settings', // مثال مستقبلي لحقل JSON
            // 'metadata', // مثال مستقبلي آخر
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {

        return [
            // 'Public API Name' => 'relationship_name.column_name' OR 'base_column'
            'title' => 'translation.title',
            'description' => 'translation.description',
            'image_url' => 'image', // The image_url accessor depends on the 'image' DB column.

            // categories...
            'category_id' => 'categories.id',
            'category_ids' => 'categories.id',
            'categories.title' => 'categories.translation.title',

            // options...
            'options.title' => 'options.translation.title',
        ];
    }


    public function getFilterableExtra(): array
    {
        return [
            'title' => 'translation.title',
            'description' => 'translation.description',
            'image_url' => 'image',

            // categories...
            'category_id' => 'categories.id',
            'category_ids' => 'categories.id',
            'categories.title' => 'categories.translation.title',

            // options...
            'options.title' => 'options.translation.title',
        ];
    }


    public function getSortableExtra(): array
    {
        return [
            'name',
            'description',
            'categories.id',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['name', 'description'],
        ];
    }
}
