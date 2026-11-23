<?php
namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class PostsController extends Controller
{
    // GET /public/posts - read all (tanpa login)
    public function index()
    {
        $posts = Post::OrderBy("id", "DESC")->paginate(2)->toArray();

        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    // GET /public/post/{postID} - read detail (tanpa login)
    public function show($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(["message" => "Post not found"], 404);
        }

        return response()->json($post, 200);
    }

    // POST /public/posts - memberikan comment pada post tertentu
    public function create(Request $request)
    {
        $this->validate($request, [
            'post_id'      => 'required|integer',
            'author_name'  => 'required|max:100',
            'comment_body' => 'required',
        ]);

        $post = Post::find($request->input('post_id'));

        if (!$post) {
            return response()->json(["message" => "Post not found"], 404);
        }

        $comment = Comment::create($request->only('post_id', 'author_name', 'comment_body'));

        return response()->json($comment, 201);
    }
}