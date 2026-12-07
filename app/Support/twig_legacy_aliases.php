<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Legacy Twig aliases for PyroCMS addons
|--------------------------------------------------------------------------
|
| PyroCMS 1.x packages still reference Twig's pre-namespaced classes
| (Twig 1/2 API). Twig 3 removed those globals, so we alias the modern
| classes/interfaces back to the legacy names during Composer autoload.
|
*/

$twigLegacyAliases = [
    'Twig_Environment' => \Twig\Environment::class,
    'Twig_Template' => \Twig\Template::class,
    'Twig_SimpleFunction' => \Twig\TwigFunction::class,
    'Twig_SimpleFilter' => \Twig\TwigFilter::class,
    'Twig_SimpleTest' => \Twig\TwigTest::class,
    'Twig_ExtensionInterface' => \Twig\Extension\ExtensionInterface::class,
    'Twig_Extension_GlobalsInterface' => \Twig\Extension\GlobalsInterface::class,
    'Twig_NodeVisitorInterface' => \Twig\NodeVisitor\NodeVisitorInterface::class,
    'Twig_TokenParserInterface' => \Twig\TokenParser\TokenParserInterface::class,
    'Twig_LoaderInterface' => \Twig\Loader\LoaderInterface::class,
    'Twig_Error' => \Twig\Error\Error::class,
    'Twig_Error_Loader' => \Twig\Error\LoaderError::class,
    'Twig_Error_Runtime' => \Twig\Error\RuntimeError::class,
    'Twig_Error_Syntax' => \Twig\Error\SyntaxError::class,
];

foreach ($twigLegacyAliases as $legacy => $modern) {
    if (!class_exists($legacy, false) && !interface_exists($legacy, false)) {
        class_alias($modern, $legacy);
    }
}

$collectiveHtmlAliases = [
    'Collective\\Html\\HtmlBuilder' => \Anomaly\Streams\Platform\Html\HtmlBuilder::class,
    'Collective\\Html\\FormBuilder' => \Anomaly\Streams\Platform\Html\FormBuilder::class,
];

foreach ($collectiveHtmlAliases as $legacy => $modern) {
    if (!class_exists($legacy, false)) {
        class_alias($modern, $legacy);
    }
}
