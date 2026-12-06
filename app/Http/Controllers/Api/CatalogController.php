<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use Illuminate\Http\Request;

class CatalogController extends ApiController
{
    /**
     * GET /api/categories
     */
    public function categories()
    {
        $categories = Category::withCount('courses')->orderBy('name')->get();

        return $this->ok($categories);
    }

    /**
     * GET /api/courses — public catalogue, searchable and filterable.
     */
    public function index(Request $request)
    {
        $query = Course::query()
            ->where('is_published', true)
            ->with(['instructor:id,name', 'category:id,name']);

        if ($search = $request->query('search')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category_id', $category);
        }

        if ($level = $request->query('level')) {
            $query->where('level', $level);
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->query('max_price'));
        }

        match ($request->query('sort', 'newest')) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating'     => $query->orderByDesc('rating'),
            default      => $query->latest('id'),
        };

        $courses = $query->paginate((int) $request->query('per_page', 15));

        return $this->paginated($courses);
    }

    /**
     * GET /api/courses/{course}
     */
    public function show(Course $course)
    {
        abort_unless($course->is_published || optional(request()->user())->role === 'admin', 404);

        $course->load([
            'instructor:id,name,bio,image',
            'category:id,name',
            'sections.lessons',
            'reviews.user:id,name,image',
        ]);

        return $this->ok($course);
    }

    /**
     * GET /api/courses/{course}/content — curriculum outline.
     */
    public function content(Course $course)
    {
        $course->load(['sections' => fn ($q) => $q->orderBy('order'), 'sections.lessons' => fn ($q) => $q->orderBy('order')]);

        $sections = $course->sections->map(fn ($section) => [
            'id'          => $section->id,
            'title'       => $section->title,
            'description' => $section->description,
            'order'       => $section->order,
            'lessons'     => $section->lessons->map(fn ($lesson) => [
                'id'              => $lesson->id,
                'title'           => $lesson->title,
                'type'            => $lesson->type,
                'duration'        => $lesson->duration,
                'order'           => $lesson->order,
                'is_free_preview' => (bool) $lesson->is_free_preview,
            ])->values(),
        ])->values();

        return $this->ok([
            'course'   => $course->only(['id', 'title', 'short_description']),
            'sections' => $sections,
        ]);
    }

    /**
     * GET /api/courses/{course}/reviews
     */
    public function reviews(Course $course)
    {
        $reviews = Review::with('user:id,name,image')
            ->where('course_id', $course->id)
            ->latest('id')
            ->paginate((int) request()->query('per_page', 15));

        return $this->paginated($reviews);
    }

    /**
     * POST /api/courses/{course}/reviews — one review per student per course.
     */
    public function storeReview(Request $request, Course $course)
    {
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'course_id' => $course->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]
        );

        $course->update([
            'rating' => round((float) Review::where('course_id', $course->id)->avg('rating'), 2),
        ]);

        return $this->ok($review, 'Review saved.', $review->wasRecentlyCreated ? 201 : 200);
    }
}
