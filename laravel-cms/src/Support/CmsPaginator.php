<?php

namespace HMsoft\Cms\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class CmsPaginator
{
    /**
     * Custom pagination service for Collections.
     * The counterpart of myPaginate
     */
    public function paginate($items, $perPage = null, $page = null, $baseUrl = null, $options = []): LengthAwarePaginator
    {
        $cmsConfig = app(CmsConfig::class);

        // Get the default limit from the new service
        $perPage = $perPage ?? $cmsConfig->get('pagination.default_data_limit', 20);

        $items = $items instanceof Collection ? $items : Collection::make($items);

        // Handle the case of getting all
        if ($perPage == 'all' || $page == 'all') {
            $perPage = $items->count() ?: 1;
            $page = 1;
        }

        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);

        $lap = new LengthAwarePaginator(
            $items->forPage($page, $perPage),
            $items->count(),
            max((int)$perPage, 1),
            $page,
            $options
        );

        if ($baseUrl) {
            $lap->setPath($baseUrl);
        }

        return $lap;
    }
}
