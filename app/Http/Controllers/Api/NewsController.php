<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

/**
 * @tags News
 */
class NewsController extends Controller
{
    /**
     * List all news
     * 
     * Returns a paginated list of all news articles with their authors and comments.
     * 
     * @unauthenticated
     * 
     * @queryParam page integer The page number for pagination. Example: 1
     * 
     * @response 200 {
     *   "current_page": 1,
     *   "data": [
     *     {
     *       "id": 1,
     *       "title": "Breaking News",
     *       "content": "News content here...",
     *       "category": "general",
     *       "image": "https://example.com/image.jpg",
     *       "views": 100,
     *       "author": "John Doe",
     *       "user": {"id": 1, "name": "John Doe"},
     *       "comments": []
     *     }
     *   ],
     *   "per_page": 10,
     *   "total": 50
     * }
     */
    public function index()
    {
        $news = News::with(['user', 'comments'])->latest()->paginate(10);
        return response()->json($news);
    }

    /**
     * Show single news
     * 
     * Returns a specific news article by ID with author and comments. Also increments the view count.
     * 
     * @unauthenticated
     * 
     * @urlParam id integer required The ID of the news article. Example: 1
     * 
     * @response 200 {
     *   "id": 1,
     *   "title": "Breaking News",
     *   "content": "Full news content...",
     *   "category": "general",
     *   "image": "https://example.com/image.jpg",
     *   "views": 101,
     *   "author": "John Doe",
     *   "user": {"id": 1, "name": "John Doe"},
     *   "comments": [{"id": 1, "comment": "Great article!", "user": {"id": 2, "name": "Jane"}}]
     * }
     * @response 404 {"message": "News not found"}
     */
    public function show($id)
    {
        $news = News::with(['user', 'comments.user'])->find($id);

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        $news->increment('views');

        return response()->json($news);
    }

    /**
     * Create news
     * 
     * Creates a new news article. Requires authentication.
     * 
     * @bodyParam title string required The title of the news article. Max 255 characters. Example: Breaking News Today
     * @bodyParam content string required The full content of the news article. Example: This is the full content of the news...
     * @bodyParam category string optional The category of the news. Defaults to "general". Example: technology
     * @bodyParam image string optional URL to the news image. Example: https://example.com/image.jpg
     * 
     * @response 201 {
     *   "message": "News created successfully",
     *   "news": {
     *     "id": 1,
     *     "title": "Breaking News Today",
     *     "content": "This is the full content...",
     *     "category": "technology",
     *     "user_id": 1
     *   }
     * }
     * @response 422 {"errors": {"title": ["The title field is required."]}}
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'nullable|string',
            'image' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $news = News::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'content' => $request->content,
            'category' => $request->category ?? 'general',
            'image' => $request->image,
        ]);

        return response()->json([
            'message' => 'News created successfully',
            'news' => $news
        ], 201);
    }


    /**
     * Update news
     * 
     * Updates an existing news article. Only the author can update their own news.
     * 
     * @urlParam id integer required The ID of the news article. Example: 1
     * @bodyParam title string required The updated title. Max 255 characters. Example: Updated News Title
     * @bodyParam content string required The updated content. Example: Updated news content...
     * @bodyParam category string optional The updated category. Example: sports
     * @bodyParam image string optional The updated image URL. Example: https://example.com/new-image.jpg
     * 
     * @response 200 {
     *   "message": "News updated successfully",
     *   "news": {
     *     "id": 1,
     *     "title": "Updated News Title",
     *     "content": "Updated news content..."
     *   }
     * }
     * @response 403 {"message": "Unauthorized"}
     * @response 404 {"message": "News not found"}
     * @response 422 {"errors": {"title": ["The title field is required."]}}
     */
    public function update(Request $request, $id)
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        if ($news->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'nullable|string',
            'image' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $news->update($request->all());

        return response()->json([
            'message' => 'News updated successfully',
            'news' => $news
        ]);
    }

    /**
     * Delete news
     * 
     * Deletes a news article. Only the author can delete their own news.
     * 
     * @urlParam id integer required The ID of the news article to delete. Example: 1
     * 
     * @response 200 {"message": "News deleted successfully"}
     * @response 403 {"message": "Unauthorized"}
     * @response 404 {"message": "News not found"}
     */
    public function destroy($id)
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        if ($news->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $news->delete();

        return response()->json(['message' => 'News deleted successfully']);
    }
}