<?php

declare(strict_types=1);

namespace RageKit\Cli\Templates\Errors;

use RageKit\Cli\Templates\Element;
use RageKit\Cli\Templates\TemplateException;

/** Selectable text takes every press itself, so a View's ContextMenu would never open over it. */
final class SelectableUnderContextMenu extends TemplateException
{
    public function __construct(Element $element)
    {
        parent::__construct($element->file, $element->line, "selectable text can't sit in a View with a ContextMenu; add a Copy item to the menu instead (Clipboard::copy)");
    }
}
