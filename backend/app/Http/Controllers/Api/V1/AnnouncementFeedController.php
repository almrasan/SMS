<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementFeedController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        return JsonResource::collection(
            Announcement::whereIn('audience', ['all', ...$request->user()->getRoleNames()])
                ->where('published_at', '<=', now())->latest('published_at')->limit(10)
                ->get(['id', 'title', 'body', 'published_at']),
        );
    }
}
