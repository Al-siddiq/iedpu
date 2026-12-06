<?php
declare(strict_types=1);

namespace App\Libraries\Auth;

use CodeIgniter\Database\BaseConnection;

/** Presentation only: callers must authorise the request before rendering. */
final class WorkspacePresentation
{
    public function __construct(private readonly BaseConnection $db) {}

    public function render(int $id, string $surface, string $title, string $path, string $partial,
        string $script, array $data = [], array $htmlData = []): string
    {
        $service = new WorkspaceNavigation($this->db);
        $groups = $service->discover($id, true);
        if ($surface === 'directory') {
            $surface = in_array($path, array_column($groups['committee'], 'path'), true) ? 'committee' : 'branch';
        }
        $label = match ($surface) {
            'committee' => 'Committee administration',
            'branch' => 'Branch administration',
            'enumerator' => 'Enumerator workspace',
            default => 'My workspace',
        };
        return view('layouts/workspace_shell', [
            'title' => $title, 'workspaceLabel' => $label, 'activePath' => $path,
            'navigation' => $service->navigation($groups, $surface),
            'scripts' => [$script], 'htmlData' => $htmlData,
            'content' => view($partial, $data),
        ]);
    }
}
