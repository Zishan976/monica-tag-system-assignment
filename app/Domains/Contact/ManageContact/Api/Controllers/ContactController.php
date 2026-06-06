<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Models\Contact;
use Illuminate\Http\Request;

use Knuckles\Scribe\Attributes\QueryParam;
use App\Http\Resources\ContactResource;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;




class ContactController extends ApiController
{
    public function __construct()
    {
        parent::__construct();
    }


    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    #[QueryParam('tags[]', 'array', description: 'Filter contacts by tag IDs (AND logic).', required: false)]
    public function index(Request $request)
    {
        $limit = $this->getLimitPerPage();
        $tags = array_values(array_filter((array) $request->input('tags', [])));

        $query = Contact::query()
            ->where('vault_id', $request->query('vault_id'));

        if ($request->filled('tags')) {
            $query->where('listed', true);

            $n = count($tags);

            $query->join('taggables as t', function ($join) {
                $join->on('t.taggable_id', '=', 'contacts.id')
                    ->where('t.taggable_type', '=', Contact::class);
            })
                ->whereIn('t.tag_id', $tags)
                ->groupBy('contacts.id')
                ->havingRaw('COUNT(DISTINCT t.tag_id) = ?', [$n])
                ->select('contacts.*');
        }

        if ($request->filled('sort')) {
            $query->orderBy($request->input('sort'));
        }

        $paginator = $query->paginate($limit);

        return ContactResource::collection($paginator);
    }

    #[Response(['data' => true], status: 200)]
    public function attachTags(Request $request, string $contactId)
    {
        $tagIds = array_values(array_filter((array) $request->input('tag_ids', [])));

        if ($tagIds === []) {
            return $this->respondInvalidParameters('No tag_ids provided');
        }

        $contact = Contact::query()
            ->where('vault_id', $request->query('vault_id'))
            ->findOrFail($contactId);

        $contact->tags()->syncWithoutDetaching($tagIds);

        // Invalidate cached tag listing
        \Illuminate\Support\Facades\Cache::store()->forget('tags:list:'.$request->user()->account_id);

        return $this->respond(['data' => true]);
    }


    #[Response(['data' => true], status: 200)]
    public function detachTag(Request $request, string $contactId, string $tagId)
    {
        $contact = Contact::query()
            ->where('vault_id', $request->query('vault_id'))
            ->findOrFail($contactId);

        $contact->tags()->detach($tagId);

        // Invalidate cached tag listing
        \Illuminate\Support\Facades\Cache::store()->forget('tags:list:'.$request->user()->account_id);

        return $this->respond(['data' => true]);
    }

}


