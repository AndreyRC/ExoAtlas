<?php

namespace App\Services\Import;

use RuntimeException;

/**
 * A NASA row that cannot be imported. The importer skips and logs it.
 */
class InvalidRowException extends RuntimeException {}
