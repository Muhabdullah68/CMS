<?php

use App\Models\ComplaintAttachment;
use App\Services\ImageStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => ':memory:',
    ]);
    DB::purge('sqlite');

    Schema::create('complaint_attachments', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('complaint_id');
        $table->string('file_path');
        $table->string('provider')->nullable();
        $table->string('original_name')->nullable();
        $table->string('mime')->nullable();
        $table->unsignedBigInteger('size')->nullable();
        $table->timestamp('uploaded_at')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
});

it('stores uploaded attachments only on the private local disk', function () {
    Storage::fake('local', ['visibility' => 'private']);
    $file = UploadedFile::fake()->createWithContent(
        'proof.pdf',
        "%PDF-1.4\nprivate attachment test\n%%EOF",
    );

    $result = app(ImageStorageService::class)->store($file);

    expect($result['provider'])->toBe('local')
        ->and($result['url'])->toBeNull()
        ->and($result['path'])->not->toBeNull()
        ->and(Storage::disk('local')->exists($result['path']))->toBeTrue()
        ->and(config('filesystems.disks.local.visibility'))->toBe('private');
});

it('streams an attachment through a temporary signed URL and rejects expired links', function () {
    Storage::fake('local', ['visibility' => 'private']);
    Storage::disk('local')->put('complaints/test.pdf', 'private attachment content');

    $attachment = ComplaintAttachment::create([
        'complaint_id' => 41,
        'file_path' => 'complaints/test.pdf',
        'provider' => 'local',
        'original_name' => 'test.pdf',
        'mime' => 'application/pdf',
        'size' => 27,
        'uploaded_at' => now(),
    ]);

    $url = $attachment->file_url;
    $response = $this->get($url);
    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->streamedContent())->toBe('private attachment content');

    $expiredUrl = URL::temporarySignedRoute(
        'attachments.download',
        now()->subMinute(),
        ['attachment' => $attachment->id],
    );
    $this->get($expiredUrl)->assertForbidden();
});
