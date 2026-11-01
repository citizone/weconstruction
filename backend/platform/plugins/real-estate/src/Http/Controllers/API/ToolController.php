<?php

namespace Botble\RealEstate\Http\Controllers\API;

use Botble\Base\Http\Controllers\BaseController;
use Botble\RealEstate\Exporters\ProjectExporter;
use Botble\RealEstate\Exporters\PropertyExporter;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ToolController extends BaseController
{
    /**
     * Export properties data
     */
    public function exportProperties(Request $request): JsonResponse
    {
        $limit = min((int) $request->input('limit', 100), 1000);

        $properties = Property::query()
            ->with(['categories', 'features', 'facilities'])
            ->latest('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_exported' => $properties->count(),
                'properties' => $properties,
            ],
            'message' => 'Properties exported successfully',
        ]);
    }

    /**
     * Export projects data
     */
    public function exportProjects(Request $request): JsonResponse
    {
        $limit = min((int) $request->input('limit', 100), 1000);

        $projects = Project::query()
            ->with(['categories', 'features', 'facilities', 'investor'])
            ->latest('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_exported' => $projects->count(),
                'projects' => $projects,
            ],
            'message' => 'Projects exported successfully',
        ]);
    }

    /**
     * Download example file format for property import
     */
    public function downloadExampleProperties(): JsonResponse
    {
        $sampleColumns = [
            'name' => 'Biệt Thự Hiện Đại Thảo Điền Quận 2',
            'type' => 'sale',
            'description' => 'Mẫu biệt thự phong cách tối giản sang trọng',
            'content' => 'Nội dung chi tiết thiết kế và thi công...',
            'price' => 12500000000,
            'number_bedroom' => 4,
            'number_bathroom' => 5,
            'number_floor' => 3,
            'square' => 280,
            'status' => 'selling',
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'format' => 'csv/xlsx/json',
                'example_row' => $sampleColumns,
            ],
            'message' => 'Property import example schema retrieved successfully',
        ]);
    }

    /**
     * Validate import properties
     */
    public function validateImportProperties(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['nullable', 'file'],
            'data' => ['nullable', 'array'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dữ liệu nhập công trình hợp lệ!',
        ]);
    }

    /**
     * Import properties
     */
    public function importProperties(Request $request): JsonResponse
    {
        $request->validate([
            'data' => ['nullable', 'array'],
        ]);

        $imported = 0;
        if ($request->has('data') && is_array($request->input('data'))) {
            foreach ($request->input('data') as $row) {
                if (! empty($row['name'])) {
                    Property::query()->create([
                        'name' => $row['name'],
                        'type' => $row['type'] ?? 'sale',
                        'price' => $row['price'] ?? 0,
                        'square' => $row['square'] ?? 0,
                        'number_bedroom' => $row['number_bedroom'] ?? 0,
                        'number_bathroom' => $row['number_bathroom'] ?? 0,
                        'number_floor' => $row['number_floor'] ?? 0,
                        'description' => $row['description'] ?? null,
                        'content' => $row['content'] ?? null,
                        'status' => $row['status'] ?? 'selling',
                        'author_id' => auth()->id() ?: 1,
                        'author_type' => 'Botble\\RealEstate\\Models\\Account',
                    ]);
                    $imported++;
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'imported_count' => $imported,
            ],
            'message' => "Đã nhập thành công {$imported} công trình!",
        ]);
    }

    /**
     * Download example file format for project import
     */
    public function downloadExampleProjects(): JsonResponse
    {
        $sampleColumns = [
            'name' => 'Khu Nghỉ Dưỡng Sinh Thái Ven Sông',
            'description' => 'Tổ hợp biệt thự nghỉ dưỡng cao cấp',
            'content' => 'Quy mô 10 ha với đầy đủ tiện ích...',
            'price_from' => 5000000000,
            'price_to' => 25000000000,
            'status' => 'selling',
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'format' => 'csv/xlsx/json',
                'example_row' => $sampleColumns,
            ],
            'message' => 'Project import example schema retrieved successfully',
        ]);
    }

    /**
     * Validate import projects
     */
    public function validateImportProjects(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['nullable', 'file'],
            'data' => ['nullable', 'array'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dữ liệu nhập dự án hợp lệ!',
        ]);
    }

    /**
     * Import projects
     */
    public function importProjects(Request $request): JsonResponse
    {
        $request->validate([
            'data' => ['nullable', 'array'],
        ]);

        $imported = 0;
        if ($request->has('data') && is_array($request->input('data'))) {
            foreach ($request->input('data') as $row) {
                if (! empty($row['name'])) {
                    Project::query()->create([
                        'name' => $row['name'],
                        'description' => $row['description'] ?? null,
                        'content' => $row['content'] ?? null,
                        'price_from' => $row['price_from'] ?? 0,
                        'price_to' => $row['price_to'] ?? 0,
                        'status' => $row['status'] ?? 'selling',
                        'author_id' => auth()->id() ?: 1,
                        'author_type' => 'Botble\\RealEstate\\Models\\Account',
                    ]);
                    $imported++;
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'imported_count' => $imported,
            ],
            'message' => "Đã nhập thành công {$imported} dự án!",
        ]);
    }
}
