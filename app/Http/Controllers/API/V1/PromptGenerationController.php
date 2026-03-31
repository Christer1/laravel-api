<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GeneratePromptRequest;
use App\Http\Resources\PromptGenerationResource;
use App\Services\OpenAiService;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Request;

/**
 * Prompt Generation Management
 *
 * Manage AI-generated prompts from images, including listing and storage.
 */
class PromptGenerationController extends Controller
{
    public function __construct(private OpenAiService $openAiService) {}

    /**
     * List Prompt Generations
     *
     * Retrieve a list of all prompt generations for the authenticated user.
     */
    public function index(Request $request)
    {


        $user = request()->user();
        $promptGenerations = $user->promptGenerations()->latest()->get();
        
        // if($request->has('search') && !empty($request->search)){
        //     $promptGenerations = $promptGenerations->where('generated_prompt', 'like', "%{$request->search}%");
        // }

        return PromptGenerationResource::collection($promptGenerations);
    }

    /**
     * Generate Prompt
     *
     * Generate a descriptive prompt from an image
     *
     * @unauthenticated
     */
    public function store(GeneratePromptRequest $request)
    {
        //
        $user = $request->user();
        $image = $request->file('image');

        $originalFilename = $image->getClientOriginalName();
        $sanitizeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalFilename, PATHINFO_FILENAME));
        $extension = $image->getClientOriginalExtension();
        $safeFileName = $sanitizeName.'_'.Str::random(30).'.'.$extension;
        $imagePath = $image->storeAs('uploads/images', $safeFileName, 'public');

        $generatedPrompt = $this->openAiService->generatePromptFromImage($image);

        $imageGeneration = $user->promptGenerations()->create([
            'image_path' => $imagePath,
            'generated_prompt' => $generatedPrompt,
            'original_filename' => $originalFilename,
            'file_size' => $image->getSize(),
            'mime_type' => $image->getMimeType(),
        ]);

        return new PromptGenerationResource($imageGeneration);

    }
}
