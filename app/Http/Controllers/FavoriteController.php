<?php

namespace App\Http\Controllers;

use App\Http\Requests\Favorites\ToggleFavoriteRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item\Item;
use App\Repositories\Contracts\FavoriteRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteRepositoryInterface $repository) {}

    public function index(Request $request)
    {
        $currentUser = $request->user();
        $currentUserIsAdmin = $currentUser && $currentUser->type == 'admin';
        $userId = $request->user()->id;

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Item::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($userId, $currentUser, $currentUserIsAdmin) {
                $query->whereHas('favoritedBy', function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                });

                $relationships = ItemController::loadRelationships('', $currentUser, $currentUserIsAdmin);
                $childItemRelationships = ItemController::loadRelationships('bundleComponents.childItem.', $currentUser, $currentUserIsAdmin);
                $query->with($relationships);
                $query->with($childItemRelationships);
            },
        );

        return CmsResponse::success(
            data: ItemResource::collection($result['data']),
            pagination: $result['pagination']
        );
    }

    /**
     * Add or Remove item from favorites.
     */
    public function toggle(ToggleFavoriteRequest $request)
    {
        $added = $this->repository->toggleFavorite(
            $request->user()->id,
            $request->validated('item_id')
        );

        $message = $added
            ? 'Item added to favorites successfully.'
            : 'Item removed from favorites successfully.';

        return CmsResponse::success(
            message: $message,
            data: ['is_favorite' => $added]
        );
    }
}
