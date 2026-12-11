<?php

namespace Botble\Blog\Http\Controllers\API;

use Botble\Api\Http\Controllers\BaseApiController;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Facades\BaseHelper;
use Botble\Blog\Http\Resources\ListPostResource;
use Botble\Blog\Http\Resources\PostResource;
use Botble\Blog\Models\Post;
use Botble\Blog\Repositories\Interfaces\PostInterface;
use Botble\Blog\Supports\FilterPost;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Http\Request;

class PostController extends BaseApiController
{
    public function __construct(protected PostInterface $postRepository)
    {
    }

    /**
     * List posts
     *
     * @group Blog
     *
     * @queryParam per_page integer The number of items to return per page (default: 10, max: 50).
     * @queryParam page integer The page number to retrieve (default: 1).
     * @queryParam order_by string The post field to sort by (created_at, updated_at, id).
     * @queryParam order string The sort direction (asc or desc).
     * @queryParam is_featured boolean Only return posts flagged "Is featured?" in admin (1/true).
     * @queryParam category_id integer Only return posts in this category.
     * @queryParam tag_id integer Only return posts with this tag.
     * @queryParam keyword string Only return posts whose name/description contains this keyword.
     *
     * @response 200 {
     *   "error": false,
     *   "data": [
     *     {
     *       "id": 1,
     *       "title": "Sample Post",
     *       "slug": "sample-post",
     *       "excerpt": "This is a sample post excerpt",
     *       "content": "Full post content here...",
     *       "published_at": "2023-01-01T00:00:00.000000Z",
     *       "author": {
     *         "id": 1,
     *         "name": "John Doe"
     *       },
     *       "categories": [],
     *       "tags": []
     *     }
     *   ],
     *   "message": null
     * }
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'order_by' => 'sometimes|in:created_at,updated_at,id',
            'order' => 'sometimes|in:asc,desc',
        ]);

        $orderBy = $validated['order_by'] ?? 'created_at';
        $order = $validated['order'] ?? 'desc';

        // NOTE: This endpoint is the one actually served for GET /api/v1/posts
        // (it shadows App\Http\Controllers\Api\BlogApiController@getPosts), so the
        // filters the storefront relies on (is_featured, category_id, tag_id,
        // keyword) must be applied here, server-side. In particular the news
        // page's featured section paginates with is_featured=1, so checking
        // "Is featured?" on a published post in admin is what puts it there.
        $query = Post::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->with(['tags', 'categories', 'author', 'slugable']);

        if ($request->boolean('is_featured')) {
            $query->where('is_featured', true);
        }

        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        if ($tagId = $request->input('tag_id')) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('tags.id', $tagId);
            });
        }

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        // Stable ordering: many posts share the same created_at timestamp
        // (bulk imports), so always add an id tie-breaker. Without it the
        // paginated result order is undefined and posts fall between pages
        // (visible in a category but never reachable in the "all posts" list).
        $query->orderBy($orderBy, $order);

        if ($orderBy !== 'id') {
            $query->orderBy('id', $order);
        }

        // Clamp pagination inputs: per_page=0/negative would break the
        // paginator and an unbounded per_page lets one request pull the
        // whole table. 50 matches BlogApiController and the sitemap page size.
        $data = $query->paginate(
            max(1, min($request->integer('per_page', 10), 50)),
            ['*'],
            'page',
            max(1, $request->integer('page', 1))
        );

        return $this
            ->httpResponse()
            ->setData(ListPostResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Search post
     *
     * @group Blog
     *
     * @bodyParam q string required The search keyword.
     *
     * @response 200 {
     *   "error": false,
     *   "data": {
     *     "items": [
     *       {
     *         "id": 1,
     *         "title": "Sample Post",
     *         "slug": "sample-post",
     *         "excerpt": "This is a sample post excerpt"
     *       }
     *     ],
     *     "query": "sample",
     *     "count": 1
     *   }
     * }
     *
     * @response 400 {
     *   "error": true,
     *   "message": "No search result"
     * }
     */
    public function getSearch(Request $request, PostInterface $postRepository)
    {
        $query = BaseHelper::stringify($request->input('q'));
        $posts = $postRepository->getSearch($query);

        $data = [
            'items' => $posts,
            'query' => e($query),
            'count' => $posts->count(),
        ];

        if ($data['count'] > 0) {
            return $this
                ->httpResponse()
                ->setData(apply_filters(BASE_FILTER_SET_DATA_SEARCH, $data));
        }

        return $this
            ->httpResponse()
            ->setError()
            ->setMessage(trans('core/base::layouts.no_search_result'));
    }

    /**
     * Filters posts
     *
     * @group Blog
     * @queryParam page                 Current page of the collection. Default: 1
     * @queryParam per_page             Maximum number of items to be returned in result set.Default: 10
     * @queryParam search               Limit results to those matching a string.
     * @queryParam after                Limit response to posts published after a given ISO8601 compliant date.
     * @queryParam author               Limit result set to posts assigned to specific authors.
     * @queryParam author_exclude       Ensure result set excludes posts assigned to specific authors.
     * @queryParam before               Limit response to posts published before a given ISO8601 compliant date.
     * @queryParam exclude              Ensure result set excludes specific IDs.
     * @queryParam include              Limit result set to specific IDs.
     * @queryParam order                Order sort attribute ascending or descending. Default: desc .One of: asc, desc
     * @queryParam order_by             Sort collection by object attribute. Default: updated_at. One of: author, created_at, updated_at, id,  slug, title
     * @queryParam categories           Limit result set to all items that have the specified term assigned in the categories taxonomy.
     * @queryParam categories_exclude   Limit result set to all items except those that have the specified term assigned in the categories taxonomy.
     * @queryParam tags                 Limit result set to all items that have the specified term assigned in the tags taxonomy.
     * @queryParam tags_exclude         Limit result set to all items except those that have the specified term assigned in the tags taxonomy.
     * @queryParam featured             Limit result set to items that are sticky.
     */
    public function getFilters(Request $request)
    {
        $filters = FilterPost::setFilters($request->input());

        $data = $this->postRepository->getFilters($filters);

        return $this
            ->httpResponse()
            ->setData(ListPostResource::collection($data))
            ->toApiResponse();
    }

    /**
     * Get post by slug
     *
     * @group Blog
     * @queryParam slug Find by slug of post.
     */
    public function findBySlug(string $slug)
    {
        $slug = SlugHelper::getSlug($slug, SlugHelper::getPrefix(Post::class));

        if (! $slug) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Not found');
        }

        $post = Post::query()
            ->with(['author', 'categories', 'tags'])
            ->where([
                'id' => $slug->reference_id,
                'status' => BaseStatusEnum::PUBLISHED,
            ])
            ->first();

        if (! $post) {
            return $this
                ->httpResponse()
                ->setError()
                ->setCode(404)
                ->setMessage('Not found');
        }

        return $this
            ->httpResponse()
            ->setData(new PostResource($post))
            ->toApiResponse();
    }
}
