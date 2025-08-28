<?php

namespace Viser\Packages\Examples\Controllers;

use App\Controllers\Controller;

/**
 * Main Blog Controller.
 */
class BlogController extends Controller
{
    /**
     * Display blog homepage.
     */
    public function index()
    {
        return $this->json([
            'message' => 'Welcome to the Blog Package!',
            'version' => '1.0.0',
            'endpoints' => [
                'GET /blog/posts' => 'List all posts',
                'GET /blog/posts/{id}' => 'Show specific post',
                'POST /blog/posts' => 'Create new post',
                'PUT /blog/posts/{id}' => 'Update post',
                'DELETE /blog/posts/{id}' => 'Delete post',
                'GET /blog/posts/{postId}/comments' => 'List post comments',
                'POST /blog/posts/{postId}/comments' => 'Create comment',
                'DELETE /blog/comments/{id}' => 'Delete comment'
            ]
        ]);
    }
}