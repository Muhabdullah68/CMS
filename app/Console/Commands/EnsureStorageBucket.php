<?php

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;

class EnsureStorageBucket extends Command
{
    protected $signature = 'storage:ensure-bucket';

    protected $description = 'Create the S3 bucket (if missing) and apply a public-read policy for stored attachments.';

    public function handle(): int
    {
        $cfg = config('filesystems.disks.s3');
        $bucket = $cfg['bucket'];

        if (empty($bucket)) {
            $this->error('S3 bucket is not configured (AWS_BUCKET).');

            return self::FAILURE;
        }

        $client = new S3Client([
            'version' => 'latest',
            'region' => $cfg['region'],
            'endpoint' => $cfg['endpoint'],
            'use_path_style_endpoint' => (bool) $cfg['use_path_style_endpoint'],
            'credentials' => [
                'key' => $cfg['key'],
                'secret' => $cfg['secret'],
            ],
        ]);

        try {
            if (! $client->doesBucketExist($bucket)) {
                $client->createBucket(['Bucket' => $bucket]);
                $this->info("Created bucket: {$bucket}");
            } else {
                $this->line("Bucket already exists: {$bucket}");
            }
        } catch (\Throwable $e) {
            $this->error('Bucket creation failed: '.$e->getMessage());

            return self::FAILURE;
        }

        try {
            $client->putBucketPolicy([
                'Bucket' => $bucket,
                'Policy' => json_encode([
                    'Version' => '2012-10-17',
                    'Statement' => [[
                        'Sid' => 'PublicRead',
                        'Effect' => 'Allow',
                        'Principal' => '*',
                        'Action' => ['s3:GetObject'],
                        'Resource' => ["arn:aws:s3:::{$bucket}/*"],
                    ]],
                ]),
            ]);
            $this->info('Applied public-read bucket policy (GET objects anonymously).');
        } catch (\Throwable $e) {
            $this->warn('Could not apply bucket policy: '.$e->getMessage());
        }

        return self::SUCCESS;
    }
}
