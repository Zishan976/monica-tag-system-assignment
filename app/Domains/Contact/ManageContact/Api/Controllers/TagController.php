<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

class TagController extends ApiController
{
    private const CACHE_TTL_SECONDS = 600; // 10 minutes

    private function tagsCacheKey(string $accountId): string
    {
        return "tags:list:{$accountId}";
    }

    private function invalidateTagsCache(string $accountId): void
    {
        Cache::store()->forget($this->tagsCacheKey($accountId));
    }

    #[ResponseFromApiResource(\App\Http\Resources\TagResource::class, Tag::class, collection: true)]
    public function index(Request $request)
    {
        $accountId = (string) $request->user()->account_id;

        $tags = Cache::store()->remember(
            $this->tagsCacheKey($accountId),
            self::CACHE_TTL_SECONDS,
            function () use ($accountId) {
                // Tags are vault-scoped; we infer account ownership from vault.account_id.
                return Tag::query()
                    ->whereHas('vault', fn ($q) => $q->where('account_id', $accountId))
                    ->withCount([
                        // Usage count for contact tags only (activities can be added later).
                        'taggables as usage_count' => function ($q) {
                            $q->where('taggable_type', \App\Models\Contact::class);
                        },
                    ])
                    ->orderBy('name')
                    ->get();
            }
        );

        return \App\Http\Resources\TagResource::collection($tags);
    }

    #[Response(['data' => true], status: 201)]
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'tag_category' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:64',
        ]);

        $tag = Tag::query()->create([
            'vault_id' => $request->query('vault_id'),
            'name' => $data['name'],
            'slug' => Str::slug($data['name'], '-', language: currentLang()),
            'tag_category' => Arr::get($data, 'tag_category'),
            'color' => Arr::get($data, 'color'),
        ]);

        $this->invalidateTagsCache((string) $request->user()->account_id);

        return response()->json([
            'data' => \App\Http\Resources\TagResource::make($tag),
        ], 201);
    }

    #[Response(['data' => true], status: 200)]
    public function update(Request $request, int $id)
    {
        $tag = Tag::query()
            ->whereHas('vault', fn ($q) => $q->where('account_id', $request->user()->account_id))
            ->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'tag_category' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:64',
        ]);

        $tag->fill([
            'name' => $data['name'],
            'slug' => Str::slug($data['name'], '-', language: currentLang()),
            'tag_category' => Arr::get($data, 'tag_category'),
            'color' => Arr::get($data, 'color'),
        ])->save();

        $this->invalidateTagsCache((string) $request->user()->account_id);

        return response()->json([
            'data' => \App\Http\Resources\TagResource::make($tag),
        ], 200);
    }

    #[Response(['data' => true], status: 200)]
    public function destroy(Request $request, int $id)
    {
        $tag = Tag::query()
            ->whereHas('vault', fn ($q) => $q->where('account_id', $request->user()->account_id))
            ->findOrFail($id);

        $tag->taggables()->detach();
        $tag->delete();

        $this->invalidateTagsCache((string) $request->user()->account_id);

        return response()->json(['data' => true], 200);
    }
}

