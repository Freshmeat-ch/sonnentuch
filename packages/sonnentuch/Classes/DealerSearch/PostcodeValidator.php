<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DealerSearch;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

/**
 * Accepts only Swiss postcodes known to the dealer search, so step 2 can always show a place and a count.
 * The visible message is set per element (validationErrorMessages, code 1796036200) in the form definition.
 */
#[Autoconfigure(public: true, shared: false)]
final class PostcodeValidator extends AbstractValidator
{
    public function __construct(private readonly DealerLocator $dealerLocator) {}

    protected function isValid(mixed $value): void
    {
        if (!is_string($value) || $this->dealerLocator->findPostcode($value) === null) {
            $this->addError('Unknown postcode.', 1796036200);
        }
    }
}
