<?php

namespace App\Services\Nasa;

use RuntimeException;

/**
 * The NASA Exoplanet Archive could not be reached or rejected a query.
 */
class ExoplanetArchiveException extends RuntimeException {}
