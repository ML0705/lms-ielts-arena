<?php

namespace Tests\Unit;

use App\Services\StudentExamService;
use ReflectionMethod;
use Tests\TestCase;

class PassageMediaResolutionTest extends TestCase
{
    public function test_resolves_google_drive_links_and_preserves_other_media_types(): void
    {
        $service = app(StudentExamService::class);
        $method = new ReflectionMethod(StudentExamService::class, 'resolvePassageMedia');
        $method->setAccessible(true);

        // Khi có passageId -> trả về route stream nội bộ (type = 'audio') để dùng player gọn đẹp
        $driveStream = $method->invoke(
            $service,
            'https://drive.google.com/file/d/19RS4yjQACwyQmh4HlwIvQxIoLW09vVzP/view?usp=drive_link',
            1,
            50
        );
        $this->assertSame('audio', $driveStream['type']);
        $this->assertSame(route('files.passage-audio', 50), $driveStream['url']);

        // Khi không có passageId -> fallback sang link /preview
        $drivePreview = $method->invoke($service, 'https://drive.google.com/open?id=ABC_123-xyz', 1);
        $this->assertSame('gdrive', $drivePreview['type']);
        $this->assertSame('https://drive.google.com/file/d/ABC_123-xyz/preview', $drivePreview['url']);

        $directMp3 = $method->invoke($service, 'https://example.com/audio/listening-part1.mp3', 1, 10);
        $this->assertSame('audio', $directMp3['type']);
        $this->assertSame('https://example.com/audio/listening-part1.mp3', $directMp3['url']);

        $localAudio = $method->invoke($service, 'audio/listening-part1.mp3', 1, 10);
        $this->assertSame('audio', $localAudio['type']);
        $this->assertStringEndsWith('/storage/audio/listening-part1.mp3', $localAudio['url']);

        $writingImage = $method->invoke($service, 'https://example.com/writing-task1.jpg', 3, 11);
        $this->assertSame('image', $writingImage['type']);
        $this->assertSame('https://example.com/writing-task1.jpg', $writingImage['url']);
    }
}
