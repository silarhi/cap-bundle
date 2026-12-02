<?php

declare(strict_types=1);

/*
 * This file is part of the Cap Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\CapBundle;

use function array_map;
use function class_exists;
use function interface_exists;
use function is_array;
use function is_file;
use function is_string;

use LogicException;
use Override;
use Silarhi\CapBundle\DataCollector\CapDataCollector;
use Silarhi\CapBundle\Form\CapType;
use Silarhi\CapBundle\Validator\CapValidator;
use Silarhi\CapBundle\Verifier\CapVerifier;
use Silarhi\CapBundle\Verifier\CapVerifierInterface;
use Silarhi\CapBundle\Verifier\TestCapVerifier;
use Silarhi\CapBundle\Verifier\TraceableCapVerifier;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_locator;

use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class SilarhiCapBundle extends AbstractBundle
{
    /** The configuration key: `cap:` rather than the `silarhi_cap:` derived from the class name. */
    protected string $extensionAlias = 'cap';

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('endpoint')
                    // An env var rather than a required option: installing the bundle must not break cache:clear
                    ->defaultValue('%env(CAP_ENDPOINT)%')
                    ->cannotBeEmpty()
                    ->info('The API endpoint of the site key, as the browser reaches it: https://<your-instance>/<site-key>/')
                ->end()
                ->scalarNode('secret_key')
                    ->defaultValue('%env(CAP_SECRET_KEY)%')
                    ->cannotBeEmpty()
                    ->info('The secret key of the site key (not the ADMIN_KEY of the dashboard).')
                ->end()
                ->scalarNode('verify_url')
                    ->defaultNull()
                    ->info('The /siteverify URL, as the server reaches it (e.g. http://cap:3000/<site-key>/siteverify in Docker). Defaults to <endpoint>siteverify.')
                ->end()
                ->arrayNode('site_keys')
                    ->info('Other site keys, by name, for the site_key option of CapType and the siteKey of the Cap constraint: a light one for a newsletter, a hard one for signing up...')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('endpoint')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('secret_key')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('verify_url')->defaultNull()->end()
                        ->end()
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $siteKeys): bool => isset($siteKeys['default']))
                        ->thenInvalid('"default" is the name of the site key of cap.endpoint and cap.secret_key: name this one otherwise.')
                    ->end()
                ->end()
                ->booleanNode('enabled')
                    ->defaultTrue()
                    ->info('false renders no widget and accepts every submission: for the test environment.')
                ->end()
                ->arrayNode('test_tokens')
                    ->info('For the test environment: the tokens every site key accepts, without calling the Cap server. It rejects the others like an expired token.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->booleanNode('profiler')
                    ->defaultFalse()
                    ->info('Adds a Cap panel to the Symfony profiler: the tokens verified during the request and the answer of the Cap server.')
                ->end()
                ->scalarNode('http_client')
                    ->defaultNull()
                    ->info('PSR-18 HTTP client service ID calling /siteverify. Defaults to Symfony\'s psr18.http_client.')
                ->end()
                ->scalarNode('request_factory')
                    ->defaultNull()
                    ->info('PSR-17 request factory service ID. Defaults to the HTTP client (psr18.http_client is one).')
                ->end()
                ->scalarNode('stream_factory')
                    ->defaultNull()
                    ->info('PSR-17 stream factory service ID. Defaults to the HTTP client (psr18.http_client is one).')
                ->end()
                ->arrayNode('adapters')
                    ->info('Framework adapters of the JavaScript, opt-in: "turbo" forgets the tokens Turbo Drive submitted or cached, "live" sends the token of Live Component forms with their action only.')
                    ->enumPrototype()->values(['live', 'turbo'])->end()
                ->end()
                ->booleanNode('render_scripts')
                    ->defaultTrue()
                    ->info('Renders the <script> of the bundle with each widget. false when the Stimulus controller or your own install() call loads it.')
                ->end()
                ->arrayNode('widget')
                    ->info('Where the browser loads the Cap widget from: an asset path (the copies the bundle ships, by default) or a URL.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('script')
                            ->defaultValue(CapType::WIDGET_SCRIPT_PATH)
                            ->info('The cap-widget script, e.g. https://<your-instance>/assets/widget.js. null when your application imports cap-widget itself.')
                        ->end()
                        ->scalarNode('wasm_url')
                            ->defaultValue(CapType::WASM_PATH)
                            ->info('The cap_wasm_bg.wasm solver (window.CAP_CUSTOM_WASM_URL). null for the widget\'s default, jsDelivr.')
                        ->end()
                        ->scalarNode('hashwx_url')
                            ->defaultValue(CapType::HASHWX_PATH)
                            ->info('The hashwx.wasm solver (window.CAP_CUSTOM_HASHWX_URL). null for the widget\'s default, jsDelivr.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($builder->hasExtension('twig')) {
            $builder->prependExtensionConfig('twig', [
                'form_themes' => ['@SilarhiCap/form/cap_widget.html.twig'],
            ]);
        }

        // StimulusBundle reads assets/package.json; AssetMapper still needs to know where the controller lives
        if ($this->isAssetMapperAvailable($builder)) {
            $builder->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [__DIR__ . '/../assets/dist' => '@silarhi/cap-bundle'],
                ],
            ]);
        }
    }

    /**
     * @param array<mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var array{
         *     endpoint: string,
         *     secret_key: string,
         *     verify_url: string|null,
         *     site_keys: array<string, array{endpoint: string, secret_key: string, verify_url: string|null}>,
         *     enabled: bool,
         *     test_tokens: list<string>,
         *     profiler: bool,
         *     http_client: string|null,
         *     request_factory: string|null,
         *     stream_factory: string|null,
         *     adapters: list<string>,
         *     render_scripts: bool,
         *     widget: array{script: string|null, wasm_url: string|null, hashwx_url: string|null},
         * } $config */
        $services = $container->services();

        // FrameworkBundle registers psr18.http_client when symfony/http-client and psr/http-client are installed
        if (null === $config['http_client'] && !class_exists(Psr18Client::class)) {
            throw new LogicException('The Cap bundle redeems tokens with Symfony\'s "psr18.http_client" service by default, which needs symfony/http-client: run "composer require symfony/http-client", or set "cap.http_client" to your own PSR-18 client service.');
        }
        $httpClient = $config['http_client'] ?? 'psr18.http_client';

        if ([] !== $config['test_tokens'] && 'prod' === $builder->getParameter('kernel.environment')) {
            throw new LogicException('"cap.test_tokens" makes the Cap challenge useless: set it in the test environment only (when@test).');
        }

        $siteKeys = ['default' => [
            'endpoint' => $config['endpoint'],
            'secret_key' => $config['secret_key'],
            'verify_url' => $config['verify_url'],
        ]] + $config['site_keys'];

        $verifiers = [];
        $traceableVerifiers = [];
        foreach ($siteKeys as $name => $siteKey) {
            $id = 'default' === $name ? 'cap.verifier' : 'cap.verifier.' . $name;

            if ([] !== $config['test_tokens']) {
                $services->set($id, TestCapVerifier::class)->args([$config['test_tokens']]);
            } else {
                // The endpoint is often an env var: its trailing slash can only be normalized at runtime
                $services->set($id, CapVerifier::class)
                    ->factory([CapVerifier::class, 'fromEndpoint'])
                    ->args([
                        $siteKey['endpoint'],
                        $siteKey['secret_key'],
                        $siteKey['verify_url'],
                        service($httpClient),
                        service($config['request_factory'] ?? $httpClient),
                        service($config['stream_factory'] ?? $httpClient),
                        service('logger')->ignoreOnInvalid(),
                    ])
                    ->tag('monolog.logger', ['channel' => 'cap']);
            }

            if ($config['profiler']) {
                $services->set($id . '.traceable', TraceableCapVerifier::class)
                    ->decorate($id)
                    ->args([service('.inner'), $name, service('debug.stopwatch')->ignoreOnInvalid()])
                    ->tag('kernel.reset', ['method' => 'reset']);
                $traceableVerifiers[] = service($id . '.traceable');
            }

            if ('default' !== $name) {
                // CapVerifierInterface $signupCapVerifier, or #[Target('signup.cap_verifier')]
                $builder->registerAliasForArgument($id, CapVerifierInterface::class, $name . '.cap_verifier');
                $verifiers[$name] = service($id);
            }
        }
        $services->alias(CapVerifierInterface::class, 'cap.verifier');

        $services->set('cap.validator', CapValidator::class)
            ->args([service('cap.verifier'), $config['enabled'], service_locator($verifiers)])
            ->tag('validator.constraint_validator')
            ->tag('kernel.reset', ['method' => 'reset']);

        if ($config['profiler']) {
            $services->set('cap.data_collector', CapDataCollector::class)
                ->args([
                    $traceableVerifiers,
                    $config['enabled'],
                    [] !== $config['test_tokens'],
                    array_map(static fn (array $siteKey): string => $siteKey['endpoint'], $siteKeys),
                ])
                ->tag('data_collector', ['id' => CapDataCollector::NAME, 'template' => '@SilarhiCap/Collector/cap.html.twig']);
        }

        $services->set('cap.form_type', CapType::class)
            ->args([
                $config['endpoint'],
                $config['enabled'],
                $config['render_scripts'],
                $config['widget']['script'],
                $config['widget']['wasm_url'],
                $config['widget']['hashwx_url'],
                $config['adapters'],
                service('assets.packages')->ignoreOnInvalid(),
                service('request_stack')->ignoreOnInvalid(),
                array_map(static fn (array $siteKey): string => $siteKey['endpoint'], $config['site_keys']),
            ])
            ->tag('form.type');
    }

    private function isAssetMapperAvailable(ContainerBuilder $builder): bool
    {
        if (!interface_exists(AssetMapperInterface::class)) {
            return false;
        }

        $bundlesMetadata = $builder->getParameter('kernel.bundles_metadata');
        if (!is_array($bundlesMetadata) || !is_array($bundlesMetadata['FrameworkBundle'] ?? null)) {
            return false;
        }

        // Symfony 8.2 moved the AssetMapper configuration from FrameworkBundle to its own bundle
        if (isset($bundlesMetadata['AssetMapperBundle'])) {
            return true;
        }

        $path = $bundlesMetadata['FrameworkBundle']['path'] ?? null;

        return is_string($path) && is_file($path . '/Resources/config/asset_mapper.php');
    }
}
