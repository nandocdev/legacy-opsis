<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\FetchCiscoFinesseResourceAction;
use App\Modules\ConnectModule\Services\CitizenValidationService;
use App\Modules\ConnectModule\Services\CuicReportService;
use App\Modules\ConnectModule\Services\WebexService;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

it('habilita preventLazyLoading fuera de producción y lo desactiva en producción', function () {
    $provider = new AppServiceProvider(app());
    $method = new ReflectionMethod($provider, 'configureDefaults');
    $method->setAccessible(true);

    $originalEnv = app()['env'];
    $originalDebug = config('app.debug');
    $originalLazyLoading = Model::preventsLazyLoading();

    try {
        app()['env'] = 'testing';
        $method->invoke($provider);
        expect(Model::preventsLazyLoading())->toBeTrue();

        app()['env'] = 'production';
        config()->set('app.debug', true);
        $method->invoke($provider);

        expect(Model::preventsLazyLoading())->toBeFalse()
            ->and(config('app.debug'))->toBeFalse();
    } finally {
        app()['env'] = $originalEnv;
        config()->set('app.debug', $originalDebug);
        Model::preventLazyLoading($originalLazyLoading);
        $method->invoke($provider);
    }
});

it('aplica la política mínima de contraseña de 8 caracteres por defecto', function () {
    $short = Validator::make(
        ['password' => 'abc12'],
        ['password' => ['required', Password::defaults()]],
    );
    $valid = Validator::make(
        ['password' => 'Abcdef12!'],
        ['password' => ['required', Password::defaults()]],
    );

    expect($short->fails())->toBeTrue()
        ->and($valid->fails())->toBeFalse();
});

it('no expone identificadores completos en logs de validación ciudadana', function () {
    config()->set('contact-center.citizen_validation.base_url', 'https://validacion.test');
    config()->set('contact-center.citizen_validation.verify_ssl', true);

    Http::fake([
        'https://validacion.test/*' => Http::response(['error' => 'not found'], 404),
    ]);

    Log::spy();

    app(CitizenValidationService::class)->validate('123456789');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return ! str_contains($message, '123456789')
                && ! str_contains(json_encode($context), '123456789')
                && ($context['identifier'] ?? null) === '*****6789';
        });
});

it('no registra el cuerpo de respuestas HTTP sensibles en logs de Webex', function () {
    config()->set('services.webex.bot_token', 'token-secreto');
    config()->set('services.webex.room_id', 'room-id');

    Http::fake([
        'https://webexapis.com/v1/messages' => Http::response('cuerpo-con-credenciales', 401),
    ]);

    Log::spy();

    app(WebexService::class)->sendText('mensaje de prueba');

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return ! str_contains(json_encode($context), 'cuerpo-con-credenciales')
                && ! array_key_exists('response', $context);
        });
});

it('no incluye cuerpos de respuesta en excepciones de Cisco Finesse', function () {
    config()->set('contact-center.cisco', [
        'base_url' => 'https://finesse.test/api',
        'username' => 'usuario',
        'password' => 'secreto',
        'timeout' => 5,
        'verify_ssl' => true,
    ]);

    Http::fake([
        'https://finesse.test/*' => Http::response('cuerpo-sensible-finesse', 500),
    ]);

    try {
        app(FetchCiscoFinesseResourceAction::class)->execute('User/usuario');
        $this->fail('Se esperaba una RuntimeException de Cisco Finesse.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('HTTP 500')
            ->and($exception->getMessage())->not->toContain('cuerpo-sensible-finesse');
    }
});

it('no incluye cuerpos de respuesta en excepciones de CUIC', function () {
    config()->set('contact-center.cuic', [
        'base_url' => 'https://cuic.test',
        'domain' => 'CCX',
        'username' => 'usuario',
        'password' => 'secreto',
        'verify_ssl' => true,
        'timeout' => 5,
        'reports' => [
            'agent_state_transitions' => [
                'id' => 'reporte-1',
                'locale' => 'es_PA',
                'params' => [],
            ],
        ],
    ]);

    Http::fake([
        'https://cuic.test/*' => Http::response('cuerpo-sensible-cuic', 500),
    ]);

    try {
        app(CuicReportService::class)->executeReport('agent_state_transitions');
        $this->fail('Se esperaba una RuntimeException de CUIC.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('CUIC POST HTTP 500')
            ->and($exception->getMessage())->not->toContain('cuerpo-sensible-cuic');
    }
});

it('falla cerrado si un reporte CUIC no tiene ID configurado', function () {
    config()->set('contact-center.cuic', [
        'base_url' => 'https://cuic.test',
        'domain' => 'CCX',
        'username' => 'usuario',
        'password' => 'secreto',
        'verify_ssl' => true,
        'timeout' => 5,
        'reports' => [
            'agent_state_transitions' => [
                'id' => null,
                'locale' => 'es_PA',
                'params' => [],
            ],
        ],
    ]);

    Http::fake();

    expect(fn () => app(CuicReportService::class)->executeReport('agent_state_transitions'))
        ->toThrow(RuntimeException::class, "CUIC: El reporte 'agent_state_transitions' no tiene ID configurado.");

    Http::assertNothingSent();
});

it('no contacta validación ciudadana si falta la URL base', function () {
    config()->set('contact-center.citizen_validation.base_url', null);

    Http::fake();

    expect(app(CitizenValidationService::class)->validate('12345678'))->toBeNull();
    Http::assertNothingSent();
});
