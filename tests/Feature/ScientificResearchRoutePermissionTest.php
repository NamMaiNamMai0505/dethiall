<?php

namespace Tests\Feature;

use App\Support\ApplicationRegistry;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScientificResearchRoutePermissionTest extends TestCase
{
    public function test_every_scientific_research_route_has_registered_permissions(): void
    {
        $registered = ApplicationRegistry::permissionNames();
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'scientific-research.'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $permissions = collect($route->gatherMiddleware())
                ->filter(fn (string $middleware) => str_starts_with($middleware, 'permission:'))
                ->flatMap(fn (string $middleware) => explode('|', substr($middleware, strlen('permission:'))));

            $this->assertNotEmpty($permissions, $route->getName().' lacks a permission middleware.');
            foreach ($permissions as $permission) {
                $this->assertContains($permission, $registered, $route->getName().' uses an unregistered permission.');
            }
        }
    }
}
