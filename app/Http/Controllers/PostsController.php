<?php
namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PostsController extends Controller
{
    public function index(Request $request)
    {
    // authorization
    // check if current user is authorized to do this action

        if (Gate::denies('read-post')) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        if (Auth::user()->role === 'admin') {
            // kalau admin, akan query semua posts record
            $posts = Post::OrderBy("id", "DESC")->paginate(2)->toArray();
        } else {
            // kalau bukan admin, hanya akan query post sesuai dengan user id yang login
            $posts = Post::Where(['user_id' => Auth::user()->id])->OrderBy("id", "DESC")->paginate(2)->toArray();
        }
        // authorization end

        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        if ($this->getAccept($request) === 'application/xml') {
            return $this->respond('application/xml', $posts["data"], 200, 'posts', 'post');
        }

        return response()->json($response, 200);
    }

    private function getAccept(Request $request)
    {
        $accept = strtolower(trim(explode(';', (string) $request->header('Accept'))[0]));

        return in_array($accept, ['application/json', 'application/xml']) ? $accept : null;
    }

    private function isJsonContentType(Request $request)
    {
        $type = strtolower(trim(explode(';', (string) $request->header('Content-Type'))[0]));

        return $type === 'application/json';
    }

    private function arrayToXml(array $data, \SimpleXMLElement $xml, $itemName)
    {
        foreach ($data as $key => $value) {
            $name = is_numeric($key) ? $itemName : $key;

            if (is_array($value)) {
                $child = $xml->addChild($name);
                $this->arrayToXml($value, $child, 'item');
            } else {
                $xml->addChild($name, htmlspecialchars((string) $value));
            }
        }
    }

    private function respond($accept, $data, $status = 200, $root = 'post', $itemName = 'post')
    {
        $data = json_decode(json_encode($data), true);

        if ($accept === 'application/xml') {
            $xml = new \SimpleXMLElement('<' . $root . '/>');
            $this->arrayToXml($data, $xml, $itemName);

            return response($xml->asXML(), $status)->header('Content-Type', 'application/xml');
        }

        return response()->json($data, $status);
    }

    private function notAcceptable()
    {
        return response('Not Acceptable!', 406);
    }

    private function unsupportedMediaType()
    {
        return response('Unsupported Media Type', 415);
    }

    public function store(Request $request)
    {
        // authorization
        // check if current user is authorized to do this action

        if (Gate::denies('create-post')) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        $input = $request->all();

        if (stripos((string) $request->header('Content-Type'), 'application/xml') === 0) {
            $input = json_decode(json_encode(simplexml_load_string($request->getContent())), true);
        }

        $validationRules = [
            'title' => 'required|min:5',
            'content' => 'required|min:10',
            'status' => 'required|in:draft,published',
            'user_id' => 'required|exists:users,id'
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $post = Post::create($input);

        // jika client meminta xml (Accept: application/xml)
        if ($this->getAccept($request) === 'application/xml') {
            return $this->respond('application/xml', $post, 200, 'post');
        }

        return response()->json($post,200);
    }

    public function getPublishedPosts()
    {
        $posts = Post::where('status', 'published')->get();

        return response()->json([
            "message" => "Published posts",
            "results" => $posts
        ], 200);
    }

    public function show(Request $request, $id)
    {
        $acceptHeader = $request->header('Accept');

        if ($acceptHeader === 'application/json' || $acceptHeader === 'application/xml') {

            $post = Post::find($id);

            if (!$post) {
                if ($acceptHeader === 'application/json') {
                    return response()->json(['message' => 'Post not found'], 404);
                } else {
                    $xml = new \SimpleXMLElement('<error/>');
                    $xml->addChild('message', 'Post not found');

                    return response($xml->asXML(), 404)
                        ->header('Content-Type', 'application/xml');
                }
            }
            // authorization
            // check if current user is authorized to do this action

            if (Gate::denies('show-post', $post)) {
                return response()->json([
                    'success' => false,
                    'status' => 403,
                    'message' => 'You are unauthorized'
                ], 403);
            }
            // authorization end

            if ($acceptHeader === 'application/json') {
                return response()->json($post, 200);
            } else {
                $xml = new \SimpleXMLElement('<post/>');
                $xml->addChild('id', $post->id);
                $xml->addChild('title', htmlspecialchars($post->title));
                $xml->addChild('status', $post->status);
                $xml->addChild('content', htmlspecialchars($post->content));
                $xml->addChild('user_id', $post->user_id);
                $xml->addChild('created_at', $post->created_at);
                $xml->addChild('updated_at', $post->updated_at);

                return response($xml->asXML(), 200)
                    ->header('Content-Type', 'application/xml');
            }
        } else {
            return response('Not Acceptable!', 406);
        }
    }

    public function update(Request $request, $id)
    {
        $input = $request->all();

        $post = Post::find($id);

        if(!$post) {
            abort(404);
        }

        // authorization
        // check if current user is authorized to do this action

        if (Gate::denies('update-post', $post)) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }
        // authorization end

        // validation
        $validationRules = [
            'title' => 'required|min:5',
            'content' => 'required|min:10',
            'status' => 'required|in:draft,published',
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }
        // validation end

        $post->fill($input);
        $post->save();

        return response()->json($post, 200);
    }

    public function destroy(Request $request, $id)
    {
        $acceptHeader = $request->header('Accept');

        if ($acceptHeader === 'application/json' || $acceptHeader === 'application/xml') {

            $post = Post::find($id);

            if (!$post) {
                if ($acceptHeader === 'application/json') {
                    return response()->json(['message' => 'Post not found'], 404);
                } else {
                    $xml = new \SimpleXMLElement('<error/>');
                    $xml->addChild('message', 'Post not found');

                    return response($xml->asXML(), 404)
                        ->header('Content-Type', 'application/xml');
                }
            }

            // authorization
            // check if current user is authorized to do this action

            if (Gate::denies('delete-post', $post)) {
                return response()->json([
                    'success' => false,
                    'status' => 403,
                    'message' => 'You are unauthorized'
                ], 403);
            }
            // authorization end

            $post->delete();

            if ($acceptHeader === 'application/json') {
                return response()->json([
                    'message' => 'deleted successfully',
                    'post_id' => $id
                ], 200);
            } else {
                $xml = new \SimpleXMLElement('<result/>');
                $xml->addChild('message', 'deleted successfully');
                $xml->addChild('post_id', $id);

                return response($xml->asXML(), 200)
                    ->header('Content-Type', 'application/xml');
            }
        } else {
            return response('Not Acceptable!', 406);
        }
    }

    public function comments($postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            return response()->json(["message" => "Post not found"], 404);
        }

        $comments = $post->comments()->with(['user' => function ($query) {
            $query->select('id', 'name');
        }])->orderBy('id', 'DESC')->get();

        return response()->json([
            'message' => 'comments',
            'results' => $comments
        ], 200);
    }

    public function commentStore(Request $request, $postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            return response()->json(["message" => "Post not found"], 404);
        }

        $this->validate($request, [
            'comment_body' => 'required',
        ]);

        $comment = $post->comments()->create([
            'user_id'      => Auth::user()->id,
            'author_name'  => Auth::user()->name,
            'comment_body' => $request->input('comment_body'),
        ]);

        return response()->json($comment, 201);
    }

    public function commentDestroy($postId, $commentId)
    {
        $comment = Comment::where('post_id', $postId)->where('id', $commentId)->first();

        if (!$comment) {
            return response()->json(["message" => "Comment not found"], 404);
        }

        $comment->delete();

        return response()->json([
            'message'    => 'deleted successfully',
            'comment_id' => $commentId
        ], 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  string  $imageName
     * @return \Illuminate\Http\Response
     */
    public function image($imageName)
    {
        $imagePath = storage_path('uploads/image_post') . '/' . $imageName;
        if (file_exists($imagePath)) {
            $file = file_get_contents($imagePath);
            return response($file, 200)->header('Content-Type', 'image/jpeg');
        }

        return response()->json(array(
            "message" => "Image not found"
        ), 401);
    }
}