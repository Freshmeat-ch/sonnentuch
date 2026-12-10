<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * object-position that keeps the editor's focus area (crop variant «default») in view where object-cover cuts the
 * image. The area is relative to the crop area, which is what f:image renders. Without a focus area: centred.
 *
 * <f:image image="{image}" class="object-cover" style="object-position: {st:focusPosition(image: image)}" />
 */
final class FocusPositionViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('image', FileReference::class, 'File reference', true);
    }

    public function render(): string
    {
        $image = $this->arguments['image'];
        $focus = CropVariantCollection::create((string)$image->getProperty('crop'))->getFocusArea('default');

        return sprintf(
            '%s%% %s%%',
            round(($focus->getOffsetLeft() + $focus->getWidth() / 2) * 100, 1),
            round(($focus->getOffsetTop() + $focus->getHeight() / 2) * 100, 1),
        );
    }
}
