<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\UnserializableResponse;
use OpenAI\Factory;

class OpenAiService
{
    public function generatePromptFromImage(UploadedFile $image): string
    {
        $imageData = base64_encode(file_get_contents($image->getPathName()));
        $mimeType = $image->getMimeType();

        $client = (new Factory)->withApiKey(config('services.openai.key'))->make();

        try {
            $response = $client->chat()->create([
                'model' => 'gpt-5-mini',
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'Analyze this image and generate a detailed, descriptive
                                    prompt that could be used to recreate a similar image with AI image generation tools. 
                                    The prompt should be comprehensive, describing the visual elements, style, composition, 
                                    lighting, colors, and any other relevant details. Make it detailed enough that someone 
                                    could use it to generate a similar image. You MUST preserve aspect ratio of the original image.',
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => 'data:'.$mimeType.';base64,'.$imageData,
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
        } catch (RateLimitException $e) {
            throw new \RuntimeException('OpenAI rate limit exceeded. Please try again later.', 429, $e);
        } catch (UnserializableResponse $e) {
            throw new \RuntimeException('Unexpected response from OpenAI. Please try again.', 502, $e);
        }

        return $response->choices[0]->message->content;
    }
}
