<?php declare(strict_types=1);

namespace Shopware\Tests\Unit\Administration\Framework\Twig;

use Pentatrion\ViteBundle\Service\FileAccessor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Administration\Framework\Twig\ViteFileAccessorDecorator;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Test\Stub\Framework\BundleFixture;
use Shopware\Core\Test\Stub\Symfony\StubKernel;
use Symfony\Component\Asset\UrlPackage;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 */
#[Package('framework')]
#[CoversClass(ViteFileAccessorDecorator::class)]
class ViteFileAccessorDecoratorTest extends TestCase
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $configs = [
        '_default' => [
            'base' => 'bundles/administration/',
        ],
    ];

    private ViteFileAccessorDecorator $decorator;

    protected function setUp(): void
    {
        $kernel = new StubKernel([
            new BundleFixture('Administration', __DIR__ . '/Fixtures/Administration'),
            new BundleFixture('TestBundle', __DIR__ . '/Fixtures/TestBundle'),
        ]);

        $packageMock = $this->createMock(UrlPackage::class);
        $packageMock->method('getUrl')
            ->willReturn('https:://shopware.com');

        $this->decorator = new ViteFileAccessorDecorator(
            $this->configs,
            $packageMock,
            $kernel,
            new Filesystem(),
        );
    }

    #[DataProvider('hasFileProvider')]
    public function testHasFile(string $configName, string $fileType, bool $fileExists): void
    {
        static::assertSame($fileExists, $this->decorator->hasFile($configName, $fileType));
    }

    /**
     * @param array{'entryPoints', string, 'js', 0} $assetKeys
     */
    #[DataProvider('getDataProvider')]
    public function testGetData(bool $pullFromCache, string $configName, array $assetKeys, string $expectedAssetUrl): void
    {
        if ($pullFromCache) {
            $this->decorator->getData($configName, FileAccessor::ENTRYPOINTS);
        }

        $result = $this->decorator->getData($configName, FileAccessor::ENTRYPOINTS);

        // Dynamically check the keys
        $previousValue = null;
        foreach ($assetKeys as $key) {
            // First iteration: get value from service result
            if ($previousValue === null) {
                static::assertArrayHasKey($key, $result);
                $previousValue = $result[$key];
                continue;
            }

            // Use the previous collected value to check the next key
            static::assertArrayHasKey($key, $previousValue);
            $previousValue = $previousValue[$key];
        }

        // Check that the last key value is the expected asset URL
        static::assertSame($expectedAssetUrl, $previousValue);
    }

    /**
     * @return list<array{string, string, bool}>
     */
    public static function hasFileProvider(): array
    {
        return [
            [
                '_default',
                FileAccessor::ENTRYPOINTS,
                true,
            ],
            [
                '_default',
                FileAccessor::MANIFEST,
                true,
            ],
            [
                'TestBundle',
                FileAccessor::ENTRYPOINTS,
                true,
            ],
            [
                'TestBundle',
                FileAccessor::MANIFEST,
                true,
            ],
            [
                'invalid',
                FileAccessor::MANIFEST,
                false,
            ],
            [
                'invalid',
                FileAccessor::ENTRYPOINTS,
                false,
            ],
            [
                'invalid',
                '',
                false,
            ],
        ];
    }

    /**
     * @return list<array{bool, string, array{'entryPoints', string, 'js', 0}, string}>
     */
    public static function getDataProvider(): array
    {
        return [
            [
                false,
                '_default',
                [
                    'entryPoints',
                    'administration',
                    'js',
                    0,
                ],
                'https:://shopware.com/bundles/administration/administration/assets/app.js',
            ],
            [
                true,
                '_default',
                [
                    'entryPoints',
                    'administration',
                    'js',
                    0,
                ],
                'https:://shopware.com/bundles/administration/administration/assets/app.js',
            ],
            [
                false,
                'TestBundle',
                [
                    'entryPoints',
                    'test-bundle',
                    'js',
                    0,
                ],
                'https:://shopware.com/bundles/test/administration/assets/app.js',
            ],
            [
                true,
                'TestBundle',
                [
                    'entryPoints',
                    'test-bundle',
                    'js',
                    0,
                ],
                'https:://shopware.com/bundles/test/administration/assets/app.js',
            ],
        ];
    }
}
