<?php

namespace App\Crud;

use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

class CrudRoutes
{
    /**
     * Registers index/create/store/show/edit/update/destroy for a resource definition.
     *
     * @param  class-string<resource>  $class
     */
    public static function register(Resource $resource, string $class): void
    {
        $slug = $resource->slug();
        // Platform resources are registered inside Route::prefix('platform')->name('platform.'), which adds the prefix.
        $name = $slug;
        $controller = ResourceController::class;

        if ($resource->scope() === 'platform') {
            Route::middleware('can:'.$resource->platformPermission())->group(fn () => self::routes($resource, $class, $slug, $name, $controller));

            return;
        }

        self::routes($resource, $class, $slug, $name, $controller);
    }

    private static function routes(Resource $resource, string $class, string $slug, string $name, string $controller): void
    {

        Route::get("/{$slug}", [$controller, 'index'])->name("{$name}.index")->defaults('_resource', $class);
        Route::get("/{$slug}/create", [$controller, 'create'])->name("{$name}.create")->defaults('_resource', $class);
        Route::post("/{$slug}", [$controller, 'store'])->name("{$name}.store")->defaults('_resource', $class);
        Route::get("/{$slug}/{record}", [$controller, 'show'])->whereUuid('record')->name("{$name}.show")->defaults('_resource', $class);
        Route::get("/{$slug}/{record}/edit", [$controller, 'edit'])->whereUuid('record')->name("{$name}.edit")->defaults('_resource', $class);
        Route::put("/{$slug}/{record}", [$controller, 'update'])->whereUuid('record')->name("{$name}.update")->defaults('_resource', $class);
        Route::delete("/{$slug}/{record}", [$controller, 'destroy'])->whereUuid('record')->name("{$name}.destroy")->defaults('_resource', $class);
    }
}
