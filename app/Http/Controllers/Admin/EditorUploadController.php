<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Shared\Events\AuditableAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Upload endpoint for the rich text editor (TinyMCE). Port of legacy
 * admin/page-upload.php: images or PDF, up to 10 MB, answered in TinyMCE's
 * { "location": url } format. SVG is no longer accepted — an SVG opened
 * directly from our own domain can run script (stored XSS).
 */
class EditorUploadController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:10240'],
        ], [
            'file.mimes' => 'Formato não permitido. Use JPG, PNG, GIF, WEBP ou PDF.',
            'file.max' => 'Arquivo muito grande. Máximo 10 MB.',
            'file.required' => 'Nenhum arquivo enviado ou erro no upload.',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first('file')], 422);
        }

        $file = $request->file('file');
        $folder = strtolower($file->getClientOriginalExtension()) === 'pdf' ? 'media/pages/docs' : 'media/pages/images';
        $path = $file->store($folder, 'public');

        AuditableAction::dispatch('editor_upload', description: "Arquivo enviado pelo editor: {$path}");

        return response()->json(['location' => Storage::url($path)]);
    }
}
