<?php

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

arch('debug functions are not used in application code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('controllers extend the base controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend(Controller::class)
    ->ignoring(Controller::class);

arch('form requests extend Illuminate FormRequest')
    ->expect('App\Http\Requests')
    ->classes()
    ->toExtend(FormRequest::class);

arch('models extend Eloquent Model')
    ->expect('App\Models')
    ->classes()
    ->toExtend(Model::class);

arch('models do not depend on controllers, requests, services, or repositories')
    ->expect('App\Models')
    ->not->toUse([
        'App\Http\Controllers',
        'App\Http\Requests',
        'App\Services',
        'App\Repositories',
    ]);

arch('repositories do not depend on controllers, requests, or services')
    ->expect('App\Repositories')
    ->not->toUse([
        'App\Http\Controllers',
        'App\Http\Requests',
        'App\Services',
    ]);

arch('services do not depend on controllers or form requests')
    ->expect('App\Services')
    ->not->toUse([
        'App\Http\Controllers',
        'App\Http\Requests',
    ]);
