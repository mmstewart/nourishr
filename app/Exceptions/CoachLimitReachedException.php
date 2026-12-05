<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when a user has used all of today's coach questions.
 */
class CoachLimitReachedException extends Exception {}
