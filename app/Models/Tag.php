<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model

{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vault_id',
        'name',
        'slug',
        'tag_category',
        'color',
    ];


    /**
     * Get the vault associated with the journal tag.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Vault, $this>
     */
    public function vault(): BelongsTo
    {
        return $this->belongsTo(Vault::class);
    }

    /**
     * Get the posts associated with the journal tag.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany<\App\Models\Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /**
     * Get the journal tag's feed item.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphOne<\App\Models\ContactFeedItem, $this>
     */
    public function feedItem(): MorphOne
    {
        return $this->morphOne(ContactFeedItem::class, 'feedable');
    }

    /**
     * Polymorphic pivot entries for this tag.
     *
     * Note: For future taggable types, we’ll rely on the `taggables` table.
     */
    public function taggables()
    {
        return $this->morphedByMany(
            related: \Illuminate\Database\Eloquent\Model::class,
            table: 'taggables',
            name: 'taggable',
            inverse: 'taggable_type',
            foreignPivotKey: 'tag_id',
            relatedPivotKey: 'taggable_id',
        );
    }


    /**
     * Contacts tagged with this tag.
     */
    public function contacts(): MorphToMany
    {
        return $this->morphedByMany(
            related: \App\Models\Contact::class,
            table: 'taggables',
            name: 'taggable'
        );
    }
}

