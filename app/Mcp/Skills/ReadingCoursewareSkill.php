<?php

namespace App\Mcp\Skills;

use Laravel\Mcp\Server\Skill;

/**
 * Courseware has no API, so the server can only tell the agent how a student
 * would read it. Clients with MCP skill support load this on demand, the
 * others get the same text from the read-courseware prompt.
 */
class ReadingCoursewareSkill extends Skill
{
    public function path(): string
    {
        return 'skills/reading-courseware';
    }
}
