<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Variabel\Sonnentuch\DealerSearch\DealerLocator;

/**
 * Place and number of dealers around a postcode, for the emails of the dealer search.
 * The postcode has passed the PostcodeValidator there, so an unknown one is a bug.
 *
 * <st:dealerSearch postcode="{form.postcode}" as="result">{result.count} {result.place}</st:dealerSearch>
 */
#[Autoconfigure(public: true)]
final class DealerSearchViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function __construct(private readonly DealerLocator $dealerLocator) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('postcode', 'string', 'Postcode entered by the visitor', true);
        $this->registerArgument('as', 'string', 'Variable name for {postcode, place, count, radius}', false, 'result');
    }

    public function render(): string
    {
        $postcode = $this->dealerLocator->findPostcode((string)$this->arguments['postcode']);
        if ($postcode === null) {
            throw new \RuntimeException('Unknown postcode "' . $this->arguments['postcode'] . '" reached the dealer count.', 1796036300);
        }

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], [
            'postcode' => $postcode['plz'],
            'place' => $postcode['ort'],
            'count' => $this->dealerLocator->countNear($postcode['lat'], $postcode['lng']),
            'radius' => DealerLocator::RADIUS_KM,
        ]);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }
}
