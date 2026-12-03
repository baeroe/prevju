<?php

namespace App\Mcp\Tools;

use App\Models\Site;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Hash;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create an empty site. Returns its id and the link to send to the client: review_url if comments_enabled (the client comments there), else url. Add files with write-files or get-upload-url, after checking the project against get-compatibility.')]
class CreateSite extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'nullable|string|max:255',
            'project_id' => 'nullable|integer|exists:projects,id',
            'comments_enabled' => 'boolean',
        ]);

        $site = Site::create([
            'name' => $data['name'],
            'password' => filled($data['password'] ?? null) ? Hash::make($data['password']) : null,
            'project_id' => $data['project_id'] ?? null,
            'comments_enabled' => $data['comments_enabled'] ?? false,
        ]);

        return Response::json($site->summary());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Shown in the admin and on the password page, e.g. "Relaunch Bäckerei Kurz"')->required(),
            'password' => $schema->string()->description('Optional. Clients must enter it to view the site.'),
            'project_id' => $schema->integer()->description('Optional. Put the site into this project (see list-projects).'),
            'comments_enabled' => $schema->boolean()->description('Optional, default false. true lets clients comment in the view at review_url; then send them review_url instead of url.'),
        ];
    }
}
