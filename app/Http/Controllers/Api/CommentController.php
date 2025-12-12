<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

/**
 * @tags Comments
 */
class CommentController extends Controller
{
    /**
     * List comments for news
     * 
     * Returns all comments for a specific news article.
     * 
     * @unauthenticated
     * 
     * @urlParam id integer required The ID of the news article. Example: 1
     * 
     * @response 200 [
     *   {
     *     "id": 1,
     *     "comment": "Great article!",
     *     "news_id": 1,
     *     "user_id": 2,
     *     "user": {"id": 2, "name": "Jane Doe"},
     *     "created_at": "2024-01-01T00:00:00.000000Z"
     *   }
     * ]
     * @response 404 {"message": "News not found"}
     */
    public function index($id)
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        $comments = $news->comments()->with('user')->latest()->get();

        return response()->json($comments);
    }

    /**
     * Add comment to news
     * 
     * Creates a new comment on a news article. Requires authentication.
     * 
     * @urlParam id integer required The ID of the news article. Example: 1
     * @bodyParam comment string required The comment text. Example: This is a great article!
     * 
     * @response 201 {
     *   "message": "Comment added successfully",
     *   "comment": {
     *     "id": 1,
     *     "comment": "This is a great article!",
     *     "news_id": 1,
     *     "user_id": 1,
     *     "user": {"id": 1, "name": "John Doe"},
     *     "created_at": "2024-01-01T00:00:00.000000Z"
     *   }
     * }
     * @response 404 {"message": "News not found"}
     * @response 422 {"errors": {"comment": ["The comment field is required."]}}
     */
    public function store(Request $request, $id)
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json(['message' => 'News not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'comment' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $comment = Comment::create([
            'user_id' => Auth::id(),
            'news_id' => $id,
            'comment' => $request->comment
        ]);

        return response()->json([
            'message' => 'Comment added successfully',
            'comment' => $comment->load('user')
        ], 201);
    }

    /**
     * Delete comment
     * 
     * Deletes a comment. Only the comment author can delete their own comments.
     * 
     * @urlParam id integer required The ID of the comment to delete. Example: 1
     * 
     * @response 200 {"message": "Comment deleted successfully"}
     * @response 403 {"message": "Unauthorized"}
     * @response 404 {"message": "Comment not found"}
     */
    public function destroy($id)
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['message' => 'Comment not found'], 404);
        }

        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Comment deleted successfully']);
    }
}