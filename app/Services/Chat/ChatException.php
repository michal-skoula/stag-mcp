<?php

namespace App\Services\Chat;

use RuntimeException;

/**
 * The LLM provider failed. The message is for the log; visitors get a plain
 * "try again" line.
 */
class ChatException extends RuntimeException {}
