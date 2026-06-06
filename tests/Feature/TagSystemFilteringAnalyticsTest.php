<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Tests\ApiTestCase;
use Tests\Traits\ApiSignIn;

class TagSystemFilteringAnalyticsTest extends ApiTestCase
{
    use ApiSignIn;





    public function test_creating_a_tag_verifies_it_appears_in_tag_list(): void
    {
        $user = User::factory()->create();
        $account = $user->account;
        $vault = $account->vaults()->create([
            'type' => 'personal',
            'name' => 'Vault',
        ]);
        $this->signIn($user);

        $create = $this->postJson('/api/tags?vault_id='.$vault->id, [
            'name' => 'colleague',
            'tag_category' => 'Work',
            'color' => '#ff0000',
        ]);
        $create->assertStatus(201);

        $list = $this->getJson('/api/tags');
        $list->assertStatus(200);
        $list->assertJsonFragment([
            'name' => 'colleague',
        ]);
    }

    public function test_attaching_two_tags_and_filtering_by_both(): void
    {
        $user = User::factory()->create();
        $account = $user->account;
        $vault = $account->vaults()->create([
            'type' => 'personal',
            'name' => 'Vault',
        ]);
        $this->signIn($user);

        $tag1 = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'Work']);
        $tag2 = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'Family']);

        $contact = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);

        $contact->tags()->sync([$tag1->id, $tag2->id]);

        $filtered = $this->getJson('/api/contacts?vault_id='.$vault->id.'&tags[]='.$tag1->id.'&tags[]='.$tag2->id);
        $filtered->assertStatus(200);

        $ids = collect($filtered->json('data.data'))->pluck('id');
        $this->assertTrue($ids->contains($contact->id));
    }

    public function test_deleting_a_tag_detaches_from_contacts(): void
    {
        $user = User::factory()->create();
        $account = $user->account;
        $vault = $account->vaults()->create([
            'type' => 'personal',
            'name' => 'Vault',
        ]);
        $this->signIn($user);

        $tag = Tag::factory()->create(['vault_id' => $vault->id, 'name' => 'Work']);
        $contact = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);
        $contact->tags()->sync([$tag->id]);

        $delete = $this->deleteJson('/api/tags/'.$tag->id);
        $delete->assertStatus(200);

        $filtered = $this->getJson('/api/contacts?vault_id='.$vault->id.'&tags[]='.$tag->id);
        $filtered->assertStatus(200);
        $ids = collect($filtered->json('data.data'))->pluck('id');
        $this->assertFalse($ids->contains($contact->id));
    }

    public function test_cache_invalidation_on_tag_creation(): void
    {
        $user = User::factory()->create();
        $account = $user->account;
        $vault = $account->vaults()->create([
            'type' => 'personal',
            'name' => 'Vault',
        ]);
        $this->signIn($user);

        $key = 'tags:list:'.$account->id;
        Cache::store()->forget($key);

        // warm cache
        $this->getJson('/api/tags');

        // create tag should invalidate
        $this->postJson('/api/tags?vault_id='.$vault->id, [
            'name' => 'Network',
        ])->assertStatus(201);

        $this->assertNull(Cache::store()->get($key));
    }
}

