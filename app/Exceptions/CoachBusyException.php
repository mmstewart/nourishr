<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a user asks the coach a question while their previous one is still being answered.
 */
class CoachBusyException extends Exception {}
