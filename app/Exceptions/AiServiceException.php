<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when the AI service configured by the user does not deliver a usable answer.
 */
class AiServiceException extends Exception {}
