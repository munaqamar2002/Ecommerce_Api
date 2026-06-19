<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\RatingRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rating\StoreRatingRequest;
use App\Http\Resources\RatingResource;
use App\Models\Item\Item;
use App\Models\Rating;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function __construct(
        private readonly RatingRepositoryInterface $repo
    ) {}

     /**
     * Display a listing of the ratings for a specific item.
     */
    public function index(Request $request, Item $item)
    {
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Rating::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($item) {
                // Scope the query to only this item's ratings.
                $query->where('item_id', $item->id);

                // Eager-load the user relationship
                //$query->with('user');
                $query->with(['user', 'item']);  

            },
        );

        $result['data'] = collect($result['data'])->map(function ($rating) use ($request) {
            return (new RatingResource($rating))->withFields($request->get('fields'));
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }


    /**
     * Store a newly created or updated rating in storage.
     */
    public function store(StoreRatingRequest $request, Item $item)
    {
        $rating = $this->repo->createOrUpdate($item, $request->user(), $request->validated());

        $rating->load(['user', 'item']); 
        return CmsResponse::success(
            message: __('Rating submitted successfully.'),
            data: (new RatingResource($rating))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

//     /**
//      * Display the specified resource.
//      */
//     public function show(Item $item)
//     {
//         $ratings = $item->ratings()->with('user:id,name')->latest()->paginate(10);
//         return RatingResource::collection($ratings);
//     }
  }
