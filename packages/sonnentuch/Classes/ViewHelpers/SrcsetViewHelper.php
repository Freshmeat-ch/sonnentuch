<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Extbase\Service\ImageService;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * srcset of an image in several widths up to the given one, cropped like f:image (crop of the file reference,
 * «c» when a height is given). Widths above the original are left out: TYPO3 would upscale them.
 *
 * <f:image image="{image}" width="800c" height="600c" srcset="{st:srcset(image: image, width: 800, height: 600)}" sizes="…" />
 */
#[Autoconfigure(public: true)]
final class SrcsetViewHelper extends AbstractViewHelper
{
    private const WIDTHS = [320, 480, 640, 800, 1024, 1360, 1600, 1920];

    public function __construct(private readonly ImageService $imageService) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('image', 'object', 'File or file reference');
        $this->registerArgument('src', 'string', 'Path like EXT:…, when there is no image object', false, '');
        $this->registerArgument('width', 'int', 'Largest width, as in f:image', true);
        $this->registerArgument('height', 'int', 'Height at the largest width; crops every width to this ratio', false, 0);
    }

    public function render(): string
    {
        $image = $this->imageService->getImage((string)$this->arguments['src'], $this->arguments['image'], false);
        $crop = $image->hasProperty('crop') ? (string)$image->getProperty('crop') : '';
        $cropArea = CropVariantCollection::create($crop)->getCropArea('default');
        $crop = $cropArea->isEmpty() ? null : $cropArea->makeAbsoluteBasedOnFile($image);
        $sourceWidth = (int)($crop?->getWidth() ?? $image->getProperty('width'));

        $maxWidth = (int)$this->arguments['width'];
        $height = (int)$this->arguments['height'];
        $widths = array_filter(self::WIDTHS, static fn(int $width): bool => $width < $maxWidth);
        $widths[] = $maxWidth;
        $widths = array_filter($widths, static fn(int $width): bool => $width <= $sourceWidth) ?: [min($maxWidth, $sourceWidth)];

        return implode(', ', array_map(function (int $width) use ($image, $crop, $maxWidth, $height): string {
            $instructions = ['width' => $width . ($height ? 'c' : ''), 'crop' => $crop];
            if ($height) {
                $instructions['height'] = (int)round($width * $height / $maxWidth) . 'c';
            }
            $processed = $this->imageService->applyProcessingInstructions($image, $instructions);
            return $this->imageService->getImageUri($processed) . ' ' . $processed->getProperty('width') . 'w';
        }, $widths));
    }
}
