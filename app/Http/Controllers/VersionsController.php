<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Version\{Store, Update, Delete};
use App\Http\Resources\Api\VersionResource;
use App\Models\Versions;
use App\Repositories\Contracts\VersionsRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class VersionsController extends Controller
{
    public function __construct(
        private readonly VersionsRepositoryInterface  $repo,
    ) {}

    public function index(Request $request)
    {

        $result =  AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Versions::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query, $option) {},
        );

        $result['data'] =  collect($result['data'])->map(function ($item) {
            return (new VersionResource($item))->withFields(request()->get('fields'));
        })->all();

        return  CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }

    public function show(string $version)
    {
        $version = Versions::where('key', $version)->first();
        if (!$version) abort(404);
        return  CmsResponse::success(
            data: (new VersionResource($version))->withFields(request()->get('fields'))
        );
    }
    public function download(Request $request, string $version)
    {
        $version = Versions::where('key', $version)->first();

        $fileUrl = $version->url;

        try {
            $response = Http::timeout(30)->get($fileUrl);

            if ($response->successful()) {
                $fileName = Str::afterLast($fileUrl, '/');

                return response($response->body())
                    ->header('Content-Type', $response->header('Content-Type'))
                    ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                    ->header('Content-Length', $response->header('Content-Length'))
                    ->header('Access-Control-Expose-Headers', 'Content-Length');
            } else {
                return response()->json(['error' => 'Unable to download file from the provided URL.'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }
    public function store(Store $request)
    {
        $validated = $request->validated();
        $version = $this->repo->store($validated);
        return  CmsResponse::success(
            message: __('messages.added_successfully'),
            data: (new VersionResource($version))->withFields(request()->get('fields'))
        );
    }

    public function update(Update $request, Versions $version)
    {
        $validated = $request->validated();
        $version = $this->repo->update($version, $validated);
        return  CmsResponse::success(
            message: __('messages.updated_successfully'),
            data: (new VersionResource($version))->withFields(request()->get('fields'))
        );
    }

    public function destroy(Delete $request, Versions $version)
    {
        $this->repo->destroy($version);
        return  CmsResponse::success(
            message: __('messages.deleted_successfully'),
        );
    }
}
