<?php

declare(strict_types=1);

namespace App\Exercise\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class VideoUrl extends Constraint
{
    public string $message = 'L\'URL vidéo doit utiliser HTTPS et provenir de youtube.com, youtu.be ou vimeo.com.';
}
