<?php

final class ApiClientTest extends TestCase
{
    public function testSuccessfulGetReturnsData(): void
    {
        $this->api->on('GET locations', [200, ['locations' => [['name' => 'fsn1']]]]);

        $result = hetznercloud_Request($this->params, 'GET', 'locations');

        $this->assertTrue($result['success']);
        $this->assertSame('fsn1', $result['data']['locations'][0]['name']);
    }

    public function testApiErrorMessageIsSurfaced(): void
    {
        $this->api->on('POST servers', [422, ['error' => ['code' => 'uniqueness_error', 'message' => 'name is already used']]]);

        $result = hetznercloud_Request($this->params, 'POST', 'servers', ['name' => 'x']);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('name is already used', $result['message']);
    }
}
