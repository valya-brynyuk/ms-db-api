<?php

use App\Services\SpService\SpServiceInterface;

beforeEach(function () {
    config(['jwt.secret' => str_repeat('t', 64)]);
    $this->sp = Mockery::mock(SpServiceInterface::class);
    $this->app->instance(SpServiceInterface::class, $this->sp);
});

function loginAs($test, int $exists = 1)
{
    $test->sp->shouldReceive('spGetCheckBrokerUser')->andReturn([(object) ['UserExists' => $exists]]);

    return $test->postJson('/api/v1/broker/check-user', ['email' => 'Broker@Example.com', 'password' => 'secret']);
}

it('rejects wrong credentials without issuing a token', function () {
    loginAs($this, 0)->assertUnauthorized()->assertJsonMissingPath('token');
});

it('protects data routes', function (string $url) {
    $this->get($url)->assertUnauthorized();
})->with([
    '/api/v1/broker?email=broker@example.com',
    '/api/v1/transaction/details?email=broker@example.com',
    '/api/v1/matter/1',
    '/api/v1/matter/1/single',
    '/api/v1/matter/1/history',
    '/api/v1/matter/1/milestone-dates',
]);

it('issues a token that opens only the owner data', function () {
    $token = loginAs($this)->assertOk()->json('token');
    $this->sp->shouldReceive('spGetBrokerListing')->once()->andReturn([]);

    $this->withToken($token)->getJson('/api/v1/broker?email=broker@example.com')->assertOk();
    $this->withToken($token)->getJson('/api/v1/broker?email=other@example.com')->assertForbidden();
    $this->withToken($token)->getJson('/api/v1/transaction/details?email=other@example.com')->assertForbidden();
});

it('rejects an expired token', function () {
    $token = loginAs($this)->json('token');
    $this->travel(9)->hours();

    $this->withToken($token)->getJson('/api/v1/broker?email=broker@example.com')->assertUnauthorized();
});

it('rejects a tampered token', function () {
    $token = loginAs($this)->json('token');

    $this->withToken($token.'x')->getJson('/api/v1/matter/1')->assertUnauthorized();
});
