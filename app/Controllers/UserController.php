<?php

namespace App\Controllers;


use Viser\Http\Request;
use Viser\Http\Response;
use App\Models\User;
use Exception;

/**
 * User Controller
 * Example controller demonstrating ORM usage
 */
class UserController extends Controller
{
    /**
     * Get all users
     */
    public function index(Request $request): Response
    {
        try {
            $users = User::all();
            
            return $this->json([
                'success' => true,
                'data' => array_map(fn($user) => $user->toArray(), $users),
                'count' => count($users)
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific user
     */
    public function show(Request $request): Response
    {
        try {
            $id = $request->route('id');
            $user = User::find($id);

            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return $this->json([
                'success' => true,
                'data' => $user->toArray()
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new user
     */
    public function store(Request $request): Response
    {
        try {
            $data = $request->all();

            // Basic validation
            if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
                return $this->json([
                    'success' => false,
                    'message' => 'Name, email, and password are required'
                ], 400);
            }

            // Check if email already exists
            $existingUser = User::findByEmail($data['email']);
            if ($existingUser) {
                return $this->json([
                    'success' => false,
                    'message' => 'Email already exists'
                ], 409);
            }

            $user = User::createUser($data);

            return $this->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user->toArray()
            ], 201);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a user
     */
    public function update(Request $request): Response
    {
        try {
            $id = $request->route('id');
            $user = User::find($id);

            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $data = $request->all();

            // Update allowed fields
            if (isset($data['name'])) {
                $user->name = $data['name'];
            }

            if (isset($data['email'])) {
                // Check if email is already taken by another user
                $existingUser = User::findByEmail($data['email']);
                if ($existingUser && $existingUser->id !== $user->id) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Email already exists'
                    ], 409);
                }
                $user->email = $data['email'];
            }

            if (isset($data['status'])) {
                $user->status = $data['status'];
            }

            if (isset($data['password'])) {
                $user->updatePassword($data['password']);
            }

            $user->save();

            return $this->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $user->toArray()
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a user
     */
    public function destroy(Request $request): Response
    {
        try {
            $id = $request->route('id');
            $user = User::find($id);

            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $user->delete();

            return $this->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get active users only
     */
    public function active(Request $request): Response
    {
        try {
            $users = User::getActiveUsers();
            
            return $this->json([
                'success' => true,
                'data' => array_map(fn($user) => $user->toArray(), $users),
                'count' => count($users)
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch active users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search users by name or email
     */
    public function search(Request $request): Response
    {
        try {
            $query = $request->get('q', '');
            
            if (empty($query)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Search query is required'
                ], 400);
            }

            $users = User::where('name', 'LIKE', "%{$query}%")
                ->orWhere('email', 'LIKE', "%{$query}%")
                ->orderBy('name', 'asc')
                ->get();

            return $this->json([
                'success' => true,
                'data' => array_map(fn($user) => $user->toArray(), $users),
                'count' => count($users),
                'query' => $query
            ]);
        } catch (Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to search users',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}