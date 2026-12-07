<?php

final class TerminateTest extends TestCase
{
    public function testExtrasAreRemovedBeforeServerAndServerDeletedLast(): void
    {
        $this->api
            ->on('GET floating_ips', [[200, ['floating_ips' => [['id' => 11]]]], [200, ['floating_ips' => []]]])
            ->on('POST floating_ips/11/actions/unassign', $this->action(70))
            ->on('GET actions/70', [200, ['action' => ['id' => 70, 'status' => 'success']]])
            ->on('DELETE floating_ips/11', [204, []])
            ->on('GET volumes', [[200, ['volumes' => [['id' => 21]]]], [200, ['volumes' => []]]])
            ->on('POST volumes/21/actions/detach', $this->action(71))
            ->on('GET actions/71', [200, ['action' => ['id' => 71, 'status' => 'success']]])
            ->on('DELETE volumes/21', [204, []])
            ->on('DELETE servers/555', [200, []]);
        foreach (['firewalls', 'networks', 'images', 'ssh_keys'] as $path) {
            $this->api->on("GET {$path}", [200, [$path => []]]);
        }

        $this->assertSame('success', hetznercloud_TerminateAccount($this->params));

        $seq = $this->api->sequence();
        $serverDelete = array_search('DELETE servers/555', $seq, true);

        $this->assertSame(count($seq) - 1, $serverDelete, 'server is deleted last');
        $this->assertLessThan($serverDelete, array_search('DELETE floating_ips/11', $seq, true));
        $this->assertLessThan($serverDelete, array_search('DELETE volumes/21', $seq, true));
    }

    public function testServerIsKeptWhenAnExtraCannotBeDeleted(): void
    {
        $this->api
            ->on('GET volumes', [200, ['volumes' => [['id' => 21]]]])
            ->on('POST volumes/21/actions/detach', $this->action(71))
            ->on('GET actions/71', [200, ['action' => ['id' => 71, 'status' => 'success']]])
            ->on('DELETE volumes/21', [423, ['error' => ['code' => 'locked', 'message' => 'volume is locked']]]);
        foreach (['floating_ips', 'firewalls', 'networks', 'images', 'ssh_keys'] as $path) {
            $this->api->on("GET {$path}", [200, [$path => []]]);
        }

        $result = hetznercloud_TerminateAccount($this->params);

        $this->assertStringStartsWith('Error:', $result);
        $this->assertStringContainsString('volume 21', $result);
        $this->assertNotContains('DELETE servers/555', $this->api->sequence());
    }

    public function testServerIsKeptWhenAResourceListingFails(): void
    {
        $this->api->on('GET floating_ips', [500, ['error' => ['code' => 'server_error', 'message' => 'boom']]]);

        $result = hetznercloud_TerminateAccount($this->params);

        $this->assertStringStartsWith('Error:', $result);
        $this->assertNotContains('DELETE servers/555', $this->api->sequence());
    }
}
