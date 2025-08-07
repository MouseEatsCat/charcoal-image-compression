<?php

namespace Charcoal\ImageCompression;

use Charcoal\Factory\FactoryInterface;
use Charcoal\Factory\GenericFactory;
use Charcoal\ImageCompression\Provider\ProviderInterface;
use Charcoal\ImageCompression\Provider\Tinify\TinifyProvider;
use Charcoal\ImageCompression\Service\ImageCompressionService;
use Psr\Container\ContainerInterface;
use DI\Container;

/**
 * Service Provider: Image Compression
 */
class ImageCompressionServiceProvider
{
    /**
     * @param Container $container
     * @return void
     */
    public function register(ContainerInterface $container)
    {
        $container->set('image-compression/config', function (ContainerInterface $container) {
            $compressionConfig = new ImageCompressionConfig();

            $moduleSettings = $container->get('config')->get('modules.charcoal/image-compression/image-compression');
            if ($moduleSettings) {
                $compressionConfig->merge($moduleSettings);
            }

            $configSettings = $container->get('config')->get('image_compression');
            if ($configSettings) {
                $compressionConfig->merge($configSettings);
            }

            return $compressionConfig;
        });

        /**
         * Factorize all providers in an array.
         *
         * @return array<ProviderInterface>
         */
        $container->set('image-compression/providers', function (ContainerInterface $container) {
            $providers = $container->get('image-compression/config')->get('providers');
            if (!$providers) {
                return [];
            }

            return \array_map(function ($provider) use ($container) {
                $type = ($provider['type'] ?? null);
                if (!$type) {
                    return null;
                }

                /** @var FactoryInterface $factory */
                $factory = $container->get('image-compression/provider/factory');

                /** @var ProviderInterface $providerObject */
                return $factory->create($type, $provider);
            }, $providers);
        });

        /**
         * @return \Charcoal\Factory\FactoryInterface
         */
        $container->set('image-compression/provider/factory', function (ContainerInterface $container) {
            return new GenericFactory([
                'base_class'       => ProviderInterface::class,
                'resolver_options' => [
                    'suffix' => 'Provider'
                ],
                'map'              => [
                    'tinify' => TinifyProvider::class,
                ],
                'callback'         => function ($provider) use ($container) {
                    $provider->setDependencies([
                        'logger' => $container->get('logger'),
                    ]);
                },
            ]);
        });

        $container->set('image-compressor', function (ContainerInterface $container) {
            return new ImageCompressor([
                'providers' => $container->get('image-compression/providers'),
                'logger'    => $container->get('logger'),
            ]);
        });

        $container->set('image-compression', function (ContainerInterface $container) {
            return new ImageCompressionService([
                'compressor'               => $container->get('image-compressor'),
                'image-compression/config' => $container->get('image-compression/config'),
                'translator'               => $container->get('translator'),
                'factory'                  => $container->get('model/factory'),
                'logger'                   => $container->get('logger'),
            ]);
        });
    }
}
