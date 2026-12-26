<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSection;
use App\Services\ResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    public function __construct(private ResultService $results) {}

    public function show(ClassSection $section): JsonResponse
    {
        return response()->json(['data' => $this->results->preview($section)]);
    }

    public function approve(Request $request, ClassSection $section): JsonResponse
    {
        $this->results->approve($section, $request->user());

        return $this->show($section);
    }

    public function return(Request $request, ClassSection $section): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->results->returnToLecturer($section, $request->user(), $data['reason']);

        return $this->show($section);
    }

    public function publish(Request $request, ClassSection $section): JsonResponse
    {
        $this->results->publish($section, $request->user());

        return $this->show($section);
    }
}
