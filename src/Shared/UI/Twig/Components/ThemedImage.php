<?php

declare(strict_types=1);

namespace App\Shared\UI\Twig\Components;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Path;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class ThemedImage
{
    public ?string $alt = null;
    public ?string $dark = null;
    public ?string $light = null;

    public function __construct(
        #[Autowire(param: 'app.image.upload_dir')]
        private readonly string $uploadDir,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {}

    public function mount(?string $image, ?string $lightImage = null): void
    {
        $uploadDir = Path::makeAbsolute($this->uploadDir, $this->projectDir);

        $this->dark = $this->existingImage($uploadDir, $image);
        $this->light = $this->existingImage($uploadDir, $lightImage);
    }

    private function existingImage(string $uploadDir, ?string $image): ?string
    {
        return $image !== null && $image !== '' && is_file(Path::join($uploadDir, $image)) ? $image : null;
    }
}
