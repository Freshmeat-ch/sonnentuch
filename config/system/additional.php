<?php

use TYPO3\CMS\Core\Core\Environment;

class AdditionalConfiguration
{
    /**
     * Include additional configurations by TYPO3_CONTEXT server variable
     *
     * Of example:
     * - TYPO3_CONTEXT: Production/Qa
     * - Possible configuration files:
     *   1. config/AdditionalConfiguration/ProductionContext.php
     *   2. config/AdditionalConfiguration/Production/QaContext.php (higher prio)
     *
     * Default TYPO3_CONTEXT values:
     * - Development
     * - Testing
     * - Production
     */
    public function loadContextDependentConfigurations(): self
    {
        $orderedListOfContextNames = [];
        $currentContext = Environment::getContext();
        do {
            $orderedListOfContextNames[] = (string)$currentContext;
        } while (($currentContext = $currentContext->getParent()));
        $orderedListOfContextNames = array_reverse($orderedListOfContextNames);
        foreach ($orderedListOfContextNames as $contextName) {
            $contextConfigFilePath = Environment::getConfigPath() . '/additionalConfiguration/' . $contextName . 'Context.php';
            if (file_exists($contextConfigFilePath)) {
                require($contextConfigFilePath);
            }
        }
        return $this;
    }

    /**
     * Append TYPO3_CONTEXT to the site name in the TYPO3 backend
     */
    public function appendContextToSiteName(): self
    {
        if (
            Environment::getContext()->isProduction() === false ||
            (string)Environment::getContext() === 'Production'
        ) {
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['sitename'] .=
                ' - ' . (string)Environment::getContext();
        }
        return $this;
    }
}

// «Angemeldet bleiben» in the dealer area, ticked by default: 30 days. Here, as settings.php is per server (deploy.php).
$GLOBALS['TYPO3_CONF_VARS']['FE']['lifetime'] = 2592000;
$GLOBALS['TYPO3_CONF_VARS']['FE']['permalogin'] = 1;

// Processed images (f:image, f:uri.image, srcset) as WebP, about a third smaller than JPEG; PNG keeps its transparency.
$GLOBALS['TYPO3_CONF_VARS']['GFX']['imageFileConversionFormats']['jpg'] = 'webp';
$GLOBALS['TYPO3_CONF_VARS']['GFX']['imageFileConversionFormats']['jpeg'] = 'webp';
$GLOBALS['TYPO3_CONF_VARS']['GFX']['imageFileConversionFormats']['png'] = 'webp';

$additionalConfiguration = new AdditionalConfiguration();
$additionalConfiguration
    ->loadContextDependentConfigurations()
    ->appendContextToSiteName();
