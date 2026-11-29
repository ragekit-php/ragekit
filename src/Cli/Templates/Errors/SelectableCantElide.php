<?php

declare(strict_types=1);

namespace RageKit\Cli\Templates\Errors;

use RageKit\Cli\Templates\Element;
use RageKit\Cli\Templates\TemplateException;

/** Slint's StyledText (what selects) has max-lines but no elide. */
final class SelectableCantElide extends TemplateException
{
    public function __construct(Element $element)
    {
        parent::__construct($element->file, $element->line, "selectable text can't elide yet; use maxLines, or drop selectable");
    }
}
