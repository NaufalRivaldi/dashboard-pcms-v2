<?php

namespace App\Support\OldData;

use RuntimeException;

/**
 * The old data cannot be copied as it is. The message says why, without personal data.
 */
class OldDataException extends RuntimeException {}
