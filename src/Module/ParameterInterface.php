<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Module;

/**
 * Marker interface for learnable/optimizable components.
 *
 * Used by optimizers to discover components whose demos and
 * instructions can be tuned. Equivalent to DSPy Python's Parameter class.
 */
interface ParameterInterface
{
}
