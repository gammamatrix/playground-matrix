<?php

/**
 * Playground
 */

declare(strict_types=1);

namespace Playground\Matrix\Concerns;

use Playground\Matrix\Models\Ticket;

/**
 * \Playground\Matrix\Concerns\Creating
 */
trait Creating
{
    protected function getProjectKey(Ticket $ticket): ?string
    {
        $key = config('playground-matrix.keys.default');
        $key = is_string($key) ? $key : null;

        $project = $ticket->project_id ? $ticket->project()->first() : null;

        if ($project) {
            if (! $project->key) {
                if (config('playground-matrix.keys.allow_empty') && empty($key)) {
                    $key = '';
                }
            } else {
                $key = $project->key;
            }
        }

        return empty($key) ? null : $key;
    }

    protected function handleTicketCode(Ticket $ticket, string|false|null $project_id = false): void
    {
        $hasKey = ! empty($ticket->key);
        $changed = $project_id !== false && $project_id !== $ticket->project_id;

        if (! $changed) {
            if ($hasKey) {
                return;
            }
        }

        $key = $this->getProjectKey($ticket);

        $ticket->key = $key;

        if (! $ticket->key && ! config('playground-matrix.keys.allow_empty')) {
            return;
        }

        $code = Ticket::where('key', 'LIKE', $ticket->key)->max('code');
        $next = is_int($code) && $code > 0 ? ++$code : 1;
        $slug = sprintf(
            '%1$s%2$s%3$d',
            $ticket->key ?? '',
            $ticket->key ? '-' : '',
            $next
        );

        $ticket->code = $next;
        $ticket->slug = $slug;
        $ticket->key_code_hash = md5($slug);
    }
}
