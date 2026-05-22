<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class BugAnalyzerController extends Controller
{
    public function index()
    {
        return view('bug-analyzer');
    }
    
    public function analyze(Request $request)
{
    $request->validate([
        'screenshot' => 'required|image|max:5120'
    ]);
    
    $image = $request->file('screenshot');
    $base64 = base64_encode(File::get($image));
    $mime = $image->getMimeType();
    
    $token = env('GITHUB_TOKEN');
    
    $prompt = 'Ты эксперт по отладке. Проанализируй скриншот с ошибкой.

Ответь ТОЛЬКО в формате JSON, без пояснений, без markdown-разметки:

{
    "error_type": "Syntax/Logic/Runtime/Config",
    "description": "краткое описание проблемы на русском",
    "solution": "пошаговое решение на русском",
    "severity": "Critical/High/Medium/Low"
}';
    
    $response = Http::withoutVerifying()
        ->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
        ])->post('https://models.inference.ai.azure.com/chat/completions', [
            'model' => 'gpt-4o-mini',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => [
                            'url' => "data:{$mime};base64,{$base64}"
                        ]]
                    ]
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 1000
        ]);
    
    if (!$response->successful()) {
        return back()->with('error', 'Ошибка API: ' . $response->body());
    }
    
    $result = $response->json()['choices'][0]['message']['content'] ?? '';
    
    $result = preg_replace('/```json\s*|\s*```/', '', $result);
    $result = trim($result);
    
    $data = json_decode($result, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return back()->with('error', 'Ошибка парсинга: ' . json_last_error_msg() . '<br>Ответ: ' . $result);
    }
    
    return view('bug-analyzer', [
        'result' => $data,
        'image' => $base64,
        'mime' => $mime
    ]);
}

}