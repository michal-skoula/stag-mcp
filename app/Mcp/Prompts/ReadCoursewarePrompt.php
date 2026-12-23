<?php

namespace App\Mcp\Prompts;

use App\Mcp\Skills\ReadingCoursewareSkill;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('read-courseware')]
#[Title('Read course materials')]
#[Description('Get the materials of a subject from Courseware ZČU. Explains how, including a safe sign-in that keeps your password away from the assistant.')]
class ReadCoursewarePrompt extends Prompt
{
    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument('subject', 'The subject, e.g. "KIV/PPA1" or its name.', required: false),
        ];
    }

    public function handle(Request $request, ReadingCoursewareSkill $skill): Response
    {
        $subject = trim((string) $request->get('subject'));
        $instructions = trim(preg_replace('/\A---\R.*?\R---\R/s', '', $skill->read('SKILL.md')));
        $ask = $subject === ''
            ? 'Help me get course materials from Courseware. Ask me which subject.'
            : "Get me the course materials for {$subject} from Courseware.";

        return Response::text($ask."\n\n".$instructions);
    }
}
