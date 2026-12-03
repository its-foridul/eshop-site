<?php

namespace App\Models;

use App\Enums\HomeSectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'category_id', 'title', 'title_bn', 'item_limit', 'sort_order', 'is_active'])]
class HomeSection extends Model
{
    protected function casts(): array
    {
        return [
            'type' => HomeSectionType::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'item_limit' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Heading shown on the website: own title if set, else a default.
     */
    public function heading(): string
    {
        $own = app()->getLocale() === 'bn' ? ($this->title_bn ?: $this->title) : $this->title;

        if ($own) {
            return $own;
        }

        return $this->type === HomeSectionType::CategoryProducts && $this->category
            ? $this->category->label()
            : $this->type->label();
    }
}
