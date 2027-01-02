<?php

use System\Models\SiteDefinition;

/**
 * SiteDefinitionTest covers base URL, route prefix and hostname matching rules.
 */
class SiteDefinitionTest extends TestCase
{
    /**
     * testMatchesBaseUrlRespectsBoundaries ensures a base URL only matches up to a path or port.
     */
    public function testMatchesBaseUrlRespectsBoundaries()
    {
        $site = $this->makeCustomUrlSite('https://example.com');

        $this->assertTrue($site->matchesBaseUrl('https://example.com'));
        $this->assertTrue($site->matchesBaseUrl('https://example.com/blog'));
        $this->assertFalse($site->matchesBaseUrl('https://example.com.au'));
        $this->assertFalse($site->matchesBaseUrl('https://example.community'));

        $site = $this->makeCustomUrlSite('https://example.com/en/');

        $this->assertTrue($site->matchesBaseUrl('https://example.com/en'));
        $this->assertTrue($site->matchesBaseUrl('https://example.com/en/'));
        $this->assertTrue($site->matchesBaseUrl('https://example.com/en/blog'));
        $this->assertFalse($site->matchesBaseUrl('https://example.com/english'));
        $this->assertFalse($site->matchesBaseUrl('https://example.com/english/blog'));
        $this->assertFalse($site->matchesBaseUrl('https://example.com'));
    }

    /**
     * testMatchesBaseUrlWithoutAppUrl ensures an empty custom URL matches nothing.
     */
    public function testMatchesBaseUrlWithoutAppUrl()
    {
        $this->assertFalse($this->makeCustomUrlSite('')->matchesBaseUrl('https://example.com/en'));
        $this->assertFalse($this->makeCustomUrlSite('/')->matchesBaseUrl('https://example.com/en'));
    }

    /**
     * testMatchesBaseUrlOnAnyPort ensures a base URL without a port matches the host on every port.
     */
    public function testMatchesBaseUrlOnAnyPort()
    {
        $site = $this->makeCustomUrlSite('http://localhost');

        $this->assertTrue($site->matchesBaseUrl('http://localhost:8000'));
        $this->assertTrue($site->matchesBaseUrl('http://localhost:8000/blog'));
        $this->assertFalse($site->matchesBaseUrl('http://localhost.example.com'));
        $this->assertFalse($site->matchesBaseUrl('http://localhost:80.example.com'));

        $site = $this->makeCustomUrlSite('http://localhost:8000');

        $this->assertTrue($site->matchesBaseUrl('http://localhost:8000'));
        $this->assertFalse($site->matchesBaseUrl('http://localhost'));
        $this->assertFalse($site->matchesBaseUrl('http://localhost:80001'));
    }

    /**
     * testRemoveRoutePrefixRespectsSegmentBoundaries ensures the prefix is only removed as a whole segment.
     */
    public function testRemoveRoutePrefixRespectsSegmentBoundaries()
    {
        $site = new SiteDefinition;
        $site->is_prefixed = true;
        $site->route_prefix = '/en';

        $this->assertSame('', $site->removeRoutePrefix('/en'));
        $this->assertSame('', $site->removeRoutePrefix('en'));
        $this->assertSame('/blog', $site->removeRoutePrefix('/en/blog'));
        $this->assertSame('/blog/post', $site->removeRoutePrefix('en/blog/post'));
        $this->assertSame('english', $site->removeRoutePrefix('/english'));
        $this->assertSame('english/blog', $site->removeRoutePrefix('/english/blog'));
    }

    /**
     * testMatchesHostnameEscapesDots ensures a dot in an allowed hostname only matches a dot.
     */
    public function testMatchesHostnameEscapesDots()
    {
        $site = $this->makeHostRestrictedSite('example.com');

        $this->assertTrue($site->matchesHostname('example.com'));
        $this->assertTrue($site->matchesHostname('EXAMPLE.COM'));
        $this->assertFalse($site->matchesHostname('exampleXcom'));
        $this->assertFalse($site->matchesHostname('sub.example.com'));
    }

    /**
     * testMatchesHostnameWithLeadingWildcard ensures *.host matches the host and its subdomains.
     */
    public function testMatchesHostnameWithLeadingWildcard()
    {
        $site = $this->makeHostRestrictedSite('*.example.com');

        $this->assertTrue($site->matchesHostname('example.com'));
        $this->assertTrue($site->matchesHostname('sub.example.com'));
        $this->assertTrue($site->matchesHostname('a.b.example.com'));
        $this->assertFalse($site->matchesHostname('exampleXcom'));
        $this->assertFalse($site->matchesHostname('badexample.com'));
    }

    /**
     * testMatchesHostnameWithInnerWildcard ensures a * inside the hostname matches one part.
     */
    public function testMatchesHostnameWithInnerWildcard()
    {
        $site = $this->makeHostRestrictedSite('api.*.example.com');

        $this->assertTrue($site->matchesHostname('api.us.example.com'));
        $this->assertTrue($site->matchesHostname('api.eu-west-1.example.com'));
        $this->assertFalse($site->matchesHostname('api.a.b.example.com'));
        $this->assertFalse($site->matchesHostname('api..example.com'));
        $this->assertFalse($site->matchesHostname('apiXus.example.com'));
        $this->assertFalse($site->matchesHostname('api.us.exampleXcom'));

        $site = $this->makeHostRestrictedSite('shop-*.example.com');

        $this->assertTrue($site->matchesHostname('shop-eu.example.com'));
        $this->assertFalse($site->matchesHostname('shop.example.com'));
    }

    /**
     * testMatchesHostnameWithTrailingWildcard ensures a trailing .* matches endings with more than one part.
     */
    public function testMatchesHostnameWithTrailingWildcard()
    {
        $site = $this->makeHostRestrictedSite('www.example.*');

        $this->assertTrue($site->matchesHostname('www.example.com'));
        $this->assertTrue($site->matchesHostname('www.example.co.uk'));
        $this->assertFalse($site->matchesHostname('www.example'));
        $this->assertFalse($site->matchesHostname('www.examples.com'));
    }

    /**
     * testMatchesHostnameWithoutHosts ensures a restricted site without hostnames matches nothing.
     */
    public function testMatchesHostnameWithoutHosts()
    {
        $site = new SiteDefinition;
        $site->is_host_restricted = true;

        $this->assertSame([], $site->getAllowHostsAsArray());
        $this->assertFalse($site->matchesHostname('example.com'));
    }

    /**
     * makeCustomUrlSite returns a site that uses a custom app URL
     */
    protected function makeCustomUrlSite(string $appUrl): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->is_custom_url = true;
        $site->app_url = $appUrl;

        return $site;
    }

    /**
     * makeHostRestrictedSite returns a site restricted to a single hostname pattern
     */
    protected function makeHostRestrictedSite(string $hostname): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->is_host_restricted = true;
        $site->allow_hosts = [['hostname' => $hostname]];

        return $site;
    }
}
