<?php

declare(strict_types=1);

namespace App\Tests\Exercise\Validator;

use App\Exercise\Validator\VideoUrl;
use App\Exercise\Validator\VideoUrlValidator;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<VideoUrlValidator>
 */
final class VideoUrlValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): VideoUrlValidator
    {
        return new VideoUrlValidator();
    }

    public function testValidUrls(): void
    {
        $constraint = new VideoUrl();

        foreach ([
            null,
            '',
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://vimeo.com/123456',
            'https://www.vimeo.com/123456',
        ] as $url) {
            $this->validator->validate($url, $constraint);
            $this->assertNoViolation();
        }
    }

    public function testInvalidUrls(): void
    {
        foreach ([
            'http://www.youtube.com/watch?v=123',
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'https://evil.com/watch?v=123',
            'not-a-url',
        ] as $index => $url) {
            $this->setUp();
            $constraint = new VideoUrl();
            $this->validator->validate($url, $constraint);
            $this->buildViolation($constraint->message)->assertRaised();
        }
    }
}
