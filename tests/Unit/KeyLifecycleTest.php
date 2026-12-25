<?php

use Elcreator\aIMage\Agent\Executor;
use Elcreator\aIMage\Gateway\Client;
use Elcreator\aIMage\Gateway\ModelCatalog;
use Elcreator\aIMage\Models\Job;
use Elcreator\aIMage\Services\Account;
use Elcreator\aIMage\Services\Actor;
use Elcreator\aIMage\Services\Keys;
use Elcreator\aIMage\Services\WorkbenchException;
use Elcreator\aIMage\Support\ApiKeys;
use Elcreator\aIMage\Support\ImageScope;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * A key's end of life: removed here, or revoked at the gateway.
 */

beforeEach(fn () => aimageReset());

/** What the live gateway answers for a key it does not know. */
function aimageInvalidKeyResponse(): \GuzzleHttp\Psr7\Response
{
    return aimageJsonResponse(['type' => 'error',
        'error' => ['type' => 'authentication_error', 'message' => 'Invalid API key']], 401);
}

test('removing your own key falls back to the site key', function () {
    ApiKeys::setSiteKey('sk-site-key-1234');
    ApiKeys::setUserKey(7, 'sk-user-key-1234');

    $key = (new Keys(new Actor(7, true, false)))->save('user', '')['key'];

    expect($key['source'])->toBe(ApiKeys::SOURCE_SITE)
        ->and($key['own_key_removable'])->toBeFalse()
        ->and(Capsule::table('user_settings')->where('setting_name', ApiKeys::SETTING)->count())->toBe(0);
});

test('an administrator can remove the site key, anyone else cannot', function () {
    ApiKeys::setSiteKey('sk-site-key-1234');

    expect(fn () => (new Keys(new Actor(7, true, false)))->save('site', ''))->toThrow(WorkbenchException::class)
        ->and(ApiKeys::siteKey())->toBe('sk-site-key-1234');

    $key = (new Keys(new Actor(1, true, true)))->save('site', '')['key'];

    expect($key['configured'])->toBeFalse()
        ->and($key['site_key_removable'])->toBeFalse()
        ->and(ApiKeys::siteKey())->toBeNull();
});

test('only an administrator is shown the stored site key, and only masked', function () {
    ApiKeys::setSiteKey('sk-site-key-1234');

    $admin = (new Actor(1, true, true))->keyState();
    $manager = (new Actor(7, true, false))->keyState();

    expect($admin['site_key_removable'])->toBeTrue()
        ->and($admin['site_key_masked'])->toEndWith('1234')->not->toContain('site-key')
        ->and($manager['site_key_removable'])->toBeFalse()
        ->and($manager['site_key_masked'])->toBe('');
});

test('a key this server cannot read can still be removed', function () {
    Capsule::table('user_settings')->insert(['user' => 7, 'setting_name' => ApiKeys::SETTING, 'setting_value' => 'garbage']);
    $actor = new Actor(7, true, false);

    expect($actor->keyState()['own_key_removable'])->toBeTrue();

    $key = (new Keys($actor))->save('user', '')['key'];

    expect($key['own_key_removable'])->toBeFalse()
        ->and($key['unreadable']['own'])->toBeFalse();
});

test('a key revoked at the gateway is reported, with the reason', function () {
    $state = (new Account(new Actor(7, true, false), aimageClientWithout([aimageInvalidKeyResponse()])))->state();

    expect($state['account'])->toBeNull()
        ->and($state['key_rejected'])->toContain('Invalid API key');
});

test('a gateway that is down, or no key at all, is not a rejected key', function () {
    $actor = new Actor(7, true, false);

    expect((new Account($actor, aimageClientWithout([aimageJsonResponse([], 502)])))->state()['key_rejected'])->toBeNull()
        ->and((new Account($actor))->state())->toBe(['account' => null, 'key_rejected' => null]);
});

test('an accepted key answers with the balance', function () {
    $state = (new Account(new Actor(7, true, false), aimageClientWithout([aimageJsonResponse(['balanceEur' => 3])])))->state();

    expect($state['key_rejected'])->toBeNull()
        ->and($state['account']['balance_eur'])->toBe(3.0);
});

test('a step refused with the live gateway\'s 401 body fails as KEY_REJECTED', function () {
    aimageUser(7, 1);
    aimageSetFileRoot('assets');
    $job = aimageJob(['user_id' => 7, 'status' => Job::STATUS_RUNNING]);
    $step = aimageStep($job);

    (new Executor(aimageClientWithout([aimageInvalidKeyResponse()]), ImageScope::forUser(7), aimageDownloader([])))
        ->advance($job, $step);

    expect($step->refresh()->error_code)->toBe('KEY_REJECTED');
});

test('each key keeps its own model list', function () {
    $client = static fn (string $key, string ...$models) => new Client($key, 'https://ai.artur.work/api/v1', new \GuzzleHttp\Client([
        'handler' => \GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
            aimageJsonResponse(['models' => array_map(static fn ($m) => ['model' => $m], $models)]),
        ])),
        'http_errors' => false,
    ]));

    expect(array_keys((new ModelCatalog($client('sk-made-by-hand', 'open-model')))->all()))->toBe(['open-model'])
        ->and(array_keys((new ModelCatalog($client('sk-connected', 'open-model', 'claude-x')))->all()))->toBe(['open-model', 'claude-x'])
        // Read again from the cache: still its own.
        ->and(array_keys((new ModelCatalog($client('sk-made-by-hand', 'not-asked')))->all()))->toBe(['open-model']);

    foreach (glob(EVO_STORAGE_PATH . '/aimage/*.json') as $file) {
        expect($file)->not->toContain('sk-');
    }
});

test('a key not made with Connect is reported as offering fewer models', function () {
    $limited = static fn (array $raw): bool => Account::normalise($raw)['models_limited'];

    expect($limited(['key' => ['app' => null]]))->toBeTrue()
        ->and($limited(['key' => ['app' => 'awoo']]))->toBeTrue()
        ->and($limited(['key' => ['app' => 'aimage']]))->toBeFalse()
        // A gateway that does not say is not accused of anything.
        ->and($limited(['key' => ['capEur' => 5]]))->toBeFalse()
        ->and($limited([]))->toBeFalse();
});

test('a manager who may not see the site key can still tell that it changed', function () {
    $manager = new Actor(7, true, false);
    expect($manager->keyState()['identity'])->toBe('');

    ApiKeys::setSiteKey('sk-site-key-1234');
    $before = $manager->keyState()['identity'];
    ApiKeys::setSiteKey('sk-site-new-1234');
    $after = $manager->keyState()['identity'];

    expect($before)->not->toBe('')->not->toContain('sk-')->and($after)->not->toBe($before)
        ->and($manager->keyState()['identity'])->toBe($after);
});
