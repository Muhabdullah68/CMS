<?php

namespace App\Http\Controllers;

use App\Models\ComplaintAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class AttachmentDownloadController extends Controller
{
    public function __invoke(ComplaintAttachment $attachment)
    {
        $disks = $attachment->provider
            ? [$attachment->provider]
            : ['local', 'public', 's3'];

        foreach ($disks as $disk) {
            $stream = null;

            try {
                $storage = Storage::disk($disk);
                if (! $storage->exists($attachment->file_path)) {
                    continue;
                }

                $stream = $storage->readStream($attachment->file_path);
                if (! is_resource($stream)) {
                    continue;
                }

                $mime = $attachment->mime ?: $storage->mimeType($attachment->file_path) ?: 'application/octet-stream';
                $filename = $attachment->original_name ?: basename($attachment->file_path);

                return response()->stream(function () use ($stream) {
                    fpassthru($stream);
                    fclose($stream);
                }, 200, [
                    'Content-Type' => $mime,
                    'Content-Disposition' => HeaderUtils::makeDisposition(
                        HeaderUtils::DISPOSITION_INLINE,
                        basename($filename),
                    ),
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]);
            } catch (\Throwable $e) {
                if (is_resource($stream)) {
                    fclose($stream);
                }

                report($e);
            }
        }

        abort(404);
    }
}
