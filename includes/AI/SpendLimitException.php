<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Thrown when an AI request is refused because a spend or rate limit was hit.
 *
 * Distinct from a provider error so AiManager does not fail over to the backup
 * engine when the block is a policy decision rather than a broken connection.
 */
class SpendLimitException extends \Exception {}
