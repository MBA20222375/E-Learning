<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends ApiController
{
    /**
     * GET /api/admin/users
     */
    public function users(Request $request)
    {
        $query = User::query()->withCount(['enrollments', 'courses']);

        if ($search = $request->query('search')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($request->has('status')) {
            $query->where('status', (bool) $request->query('status'));
        }

        return $this->paginated($query->latest('id')->paginate((int) $request->query('per_page', 15)));
    }

    /**
     * GET /api/admin/users/{user}
     */
    public function showUser(User $user)
    {
        $user->loadCount(['enrollments', 'courses']);

        return $this->ok([
            'user' => $user,
            'courses' => $user->courses()->get(['id', 'title', 'price', 'is_published']),
            'enrollments' => $user->enrollments()->with('course:id,title')->get(),
        ]);
    }

    /**
     * POST /api/admin/users
     */
    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|min:3|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|string|in:admin,instructor,student',
            'status'   => 'nullable|boolean',
        ]);

        $data['status'] = $data['status'] ?? true;

        $user = User::create($data);

        return $this->ok($user, 'User created.', 201);
    }

    /**
     * PUT /api/admin/users/{user}
     */
    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name'   => 'sometimes|string|min:3|max:255',
            'email'  => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'role'   => 'sometimes|string|in:admin,instructor,student',
            'status' => 'nullable|boolean',
        ]);

        if (isset($data['role']) && $user->id === $request->user()->id && $data['role'] !== 'admin') {
            return $this->fail('You cannot remove your own admin role.', [], 422);
        }

        $user->update($data);

        return $this->ok($user->fresh(), 'User updated.');
    }

    /**
     * DELETE /api/admin/users/{user}
     */
    public function destroyUser(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return $this->fail('You cannot delete your own account.', [], 422);
        }

        $user->delete();

        return $this->ok(null, 'User deleted.');
    }

    /**
     * POST /api/admin/categories
     */
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($data);

        return $this->ok($category, 'Category created.', 201);
    }

    /**
     * PUT /api/admin/categories/{category}
     */
    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'        => 'sometimes|string|max:100|unique:categories,name,' . $category->id,
            'description' => 'nullable|string',
        ]);

        $category->update($data);

        return $this->ok($category->fresh(), 'Category updated.');
    }

    /**
     * DELETE /api/admin/categories/{category}
     */
    public function destroyCategory(Category $category)
    {
        if ($category->courses()->exists()) {
            return $this->fail('This category still has courses. Move them first.', [], 422);
        }

        $category->delete();

        return $this->ok(null, 'Category deleted.');
    }

    /**
     * DELETE /api/reviews/{review}
     */
    public function destroyReview(Request $request, Review $review)
    {
        abort_unless(
            $request->user()->role === 'admin' || $review->user_id === $request->user()->id,
            403
        );

        $course = $review->course;
        $review->delete();

        if ($course) {
            $course->update(['rating' => round((float) Review::where('course_id', $course->id)->avg('rating'), 2)]);
        }

        return $this->ok(null, 'Review deleted.');
    }
}
