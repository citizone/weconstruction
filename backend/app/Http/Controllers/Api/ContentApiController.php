<?php

namespace App\Http\Controllers\Api;

use Botble\Contact\Models\Contact;
use Botble\Menu\Models\Menu;
use Botble\Page\Models\Page;
use Botble\RealEstate\Models\Consult;
use Botble\SimpleSlider\Models\SimpleSlider;
use Botble\Testimonial\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContentApiController extends BaseApiController
{
    /**
     * Get published pages
     */
    public function getPages(): JsonResponse
    {
        $pages = Page::where('status', 'published')
            ->with(['slugable'])
            ->get();

        return $this->respondSuccess($pages, 'Pages retrieved successfully');
    }

    /**
     * Get single page by slug or ID
     */
    public function getPage(string $slugOrId): JsonResponse
    {
        $page = Page::where('status', 'published')
            ->when(is_numeric($slugOrId), function ($q) use ($slugOrId) {
                $q->where('id', $slugOrId);
            }, function ($q) use ($slugOrId) {
                $q->whereHas('slugable', function ($sub) use ($slugOrId) {
                    $sub->where('key', $slugOrId);
                });
            })
            ->first();

        if (! $page) {
            return $this->respondNotFound('Page not found');
        }

        return $this->respondSuccess($page, 'Page details retrieved successfully');
    }

    /**
     * Get menus or specific menu by slug
     */
    public function getMenus(Request $request): JsonResponse
    {
        $slug = $request->input('slug', 'main-menu');
        $menu = Menu::where('slug', $slug)
            ->with(['menuNodes' => function ($q) {
                $q->orderBy('order');
            }])
            ->first();

        if (! $menu) {
            $allMenus = Menu::with('menuNodes')->get();
            return $this->respondSuccess($allMenus, 'Menus retrieved successfully');
        }

        return $this->respondSuccess($menu, 'Menu retrieved successfully');
    }

    /**
     * Get active sliders
     */
    public function getSliders(): JsonResponse
    {
        $sliders = SimpleSlider::where('status', 'published')
            ->with(['sliderItems' => function ($q) {
                $q->orderBy('order');
            }])
            ->get();

        return $this->respondSuccess($sliders, 'Sliders retrieved successfully');
    }

    /**
     * Get testimonials
     */
    public function getTestimonials(): JsonResponse
    {
        $testimonials = Testimonial::where('status', 'published')
            ->latest('id')
            ->get();

        return $this->respondSuccess($testimonials, 'Testimonials retrieved successfully');
    }

    /**
     * Get site settings & public contact info
     */
    public function getSettings(): JsonResponse
    {
        $settings = [
            'site_title'        => setting('site_title', 'WE Construction'),
            'site_description'  => setting('site_description', 'Chuyên gia thiết kế & thi công xây dựng'),
            'admin_logo'        => setting('admin_logo') ? rv_media_url(setting('admin_logo')) : null,
            'admin_favicon'     => setting('admin_favicon') ? rv_media_url(setting('admin_favicon')) : null,
            'hotline'           => setting('hotline', '0901 234 567'),
            'contact_email'     => setting('email_support', 'contact@weconstruction.vn'),
            'address'           => setting('address', 'Việt Nam'),
            'social_facebook'   => setting('social_facebook', ''),
            'social_youtube'    => setting('social_youtube', ''),
            'social_zalo'       => setting('social_zalo', ''),
        ];

        return $this->respondSuccess($settings, 'Settings retrieved successfully');
    }

    /**
     * Submit general contact inquiry form
     */
    public function submitContact(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:120',
            'email'   => 'required|email|max:120',
            'phone'   => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return $this->respondError('Validation error', $validator->errors(), 422);
        }

        $contact = Contact::create([
            'name'    => $request->input('name'),
            'email'   => $request->input('email'),
            'phone'   => $request->input('phone'),
            'subject' => $request->input('subject', 'Yêu cầu tư vấn xây dựng'),
            'content' => $request->input('content'),
            'status'  => 'unread',
        ]);

        return $this->respondSuccess($contact, 'Your message has been sent successfully. We will contact you soon.', [], 201);
    }

    /**
     * Submit real estate / project consultation request
     */
    public function submitConsult(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:120',
            'email'       => 'nullable|email|max:120',
            'phone'       => 'required|string|max:20',
            'content'     => 'nullable|string|max:2000',
            'property_id' => 'nullable|integer',
            'project_id'  => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->respondError('Validation error', $validator->errors(), 422);
        }

        $consult = Consult::create([
            'name'        => $request->input('name'),
            'email'       => $request->input('email'),
            'phone'       => $request->input('phone'),
            'content'     => $request->input('content', 'Tôi muốn nhận tư vấn về công trình này.'),
            'property_id' => $request->input('property_id'),
            'project_id'  => $request->input('project_id'),
            'status'      => 'unread',
        ]);

        return $this->respondSuccess($consult, 'Consultation request submitted successfully.', [], 201);
    }
}
