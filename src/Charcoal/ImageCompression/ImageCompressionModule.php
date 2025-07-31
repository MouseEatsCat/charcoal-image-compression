<?php

namespace Charcoal\ImageCompression;

use Charcoal\App\Module\AbstractModule;
use Charcoal\App\Module\ModuleInterface;
use Psr\Container\ContainerInterface;

/**
 * Charcoal Module: Image Compression
 */
class ImageCompressionModule extends AbstractModule implements ModuleInterface
{
    public const ADMIN_CONFIG = 'vendor/locomotivemtl/charcoal-image-compression/config/admin.json';
    public const APP_CONFIG   = 'vendor/locomotivemtl/charcoal-image-compression/config/config.json';

    /**
     * Setup the module's dependencies.
     *
     * @return ImageCompressionModule
     */
    public function setup(): ImageCompressionModule
    {
        /** @var ContainerInterface */
        $container = $this->app()->getContainer();

        (new ImageCompressionServiceProvider())->register($container);

        return $this;
    }
}
